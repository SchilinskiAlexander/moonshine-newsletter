<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\MoonShine;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Crud\JsonResponse;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Heading;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Layout\LineBreak;
use MoonShine\UI\Components\Metrics\Wrapped\ValueMetric;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineNewsletter\Enums\CampaignStatus;
use SchilinskiAlexander\MoonShineNewsletter\Jobs\SendCampaign;
use SchilinskiAlexander\MoonShineNewsletter\Mail\CampaignMail;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;
use SchilinskiAlexander\MoonShineNewsletter\Support\CampaignStats;
use SchilinskiAlexander\MoonShineNewsletter\Support\Tracking;

/**
 * Detailansicht mit „Testmail senden“ und „Senden“ (sofort oder geplant).
 *
 * @extends DetailPage<CampaignResource>
 */
class CampaignDetailPage extends DetailPage
{
    /**
     * Betreff der Kampagne als Seitentitel statt „Anzeigen“.
     */
    public function getTitle(): string
    {
        $item = $this->getResource()?->getItem();

        return $item instanceof Campaign && filled($item->subject) ? (string) $item->subject : parent::getTitle();
    }

    /**
     * @return ListOf<ActionButtonContract>
     */
    protected function buttons(): ListOf
    {
        return parent::buttons()
            ->prepend(
                ActionButton::make(Label::get('send'))
                    ->method('send')
                    ->withConfirm(Label::get('send'), Label::get('send_confirm'), Label::get('send'))
                    ->canSee(static fn (mixed $item): bool => $item instanceof Campaign && $item->status->isEditable())
                    ->primary()
                    ->icon('paper-airplane'),
            )
            ->prepend(
                ActionButton::make(Label::get('send_test'))
                    ->method('sendTest')
                    ->withConfirm(Label::get('send_test'), fields: [
                        Email::make(Label::get('test_email'), 'email')
                            ->default((string) (auth('moonshine')->user()?->getAttribute('email') ?? ''))
                            ->required(),
                    ], button: Label::get('send_test'))
                    ->icon('envelope'),
            );
    }

    #[AsyncMethod]
    public function sendTest(Request $request): JsonResponse
    {
        $email = (string) $request->input('email');

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages(['email' => __('validation.email', ['attribute' => Label::get('test_email')])]);
        }

        Mail::to($email)->send(new CampaignMail($this->campaign(), null));

        return (new JsonResponse)->toast(Label::get('test_sent', ['email' => $email]), ToastType::SUCCESS);
    }

    #[AsyncMethod]
    public function send(): JsonResponse
    {
        $campaign = $this->campaign();

        if (! $campaign->status->isEditable()) {
            return (new JsonResponse)->toast(Label::get('not_editable'), ToastType::ERROR);
        }

        if (! $campaign->lists()->exists()) {
            return (new JsonResponse)->toast(Label::get('no_lists'), ToastType::ERROR);
        }

        $count = $campaign->recipients()->count();

        if ($count === 0) {
            return (new JsonResponse)->toast(Label::get('no_recipients'), ToastType::ERROR);
        }

        if ($campaign->scheduled_at !== null && $campaign->scheduled_at->isFuture()) {
            $campaign->forceFill(['status' => CampaignStatus::Scheduled])->save();

            return (new JsonResponse)->toast(Label::get('scheduled', ['date' => $campaign->scheduled_at->format('d.m.Y H:i')]), ToastType::SUCCESS);
        }

        $campaign->forceFill(['status' => CampaignStatus::Sending])->save();
        SendCampaign::dispatch($campaign->id);

        return (new JsonResponse)->toast(Label::get('sending_started', ['count' => $count]), ToastType::SUCCESS);
    }

    /**
     * Statistik unter den Kampagnendaten: Kennzahlen, Klicks je Link, Empfänger.
     *
     * @return list<ComponentContract>
     */
    protected function bottomLayer(): array
    {
        $components = parent::bottomLayer();
        $item = $this->getResourceOrFail()->getItem();

        if (! $item instanceof Campaign || $item->sends()->doesntExist()) {
            return $components;
        }

        $stats = new CampaignStats($item);
        $metric = static fn (string $key, string $value, string $icon, int $span = 3): ValueMetric => ValueMetric::make(Label::get($key))
            ->value($value)
            ->icon($icon)
            ->columnSpan($span);

        $links = array_map(static fn (array $link): array => [
            'url_html' => '<a class="text-primary underline break-all" href="'.e($link['url']).'" target="_blank" rel="noopener">'.e($link['url']).'</a>',
            'clicks' => $link['clicks'],
            'people' => $link['people'],
        ], $stats->links());

        $recipients = array_map(static fn (array $row): array => [
            'email' => $row['email'],
            'name' => $row['name'],
            'sent' => $row['failed'] ? Label::get('stats_failed_short') : ($row['sent_at'] !== null ? Carbon::parse($row['sent_at'])->format('d.m.Y H:i') : '–'),
            'opened' => $row['opened_at'] !== null ? Carbon::parse($row['opened_at'])->format('d.m.Y H:i').' ('.$row['opens'].'×)' : '–',
            'clicks' => $row['clicks'] > 0 ? (string) $row['clicks'] : '–',
            'orders' => $row['orders'] > 0 ? (string) $row['orders'] : '–',
            'revenue' => $row['revenue'] > 0 ? CampaignStats::money($row['revenue']) : '–',
        ], $stats->recipients());

        return [
            ...$components,
            LineBreak::make(),
            Box::make(Label::get('stats'), [
                Grid::make([
                    $metric('stats_sent', $stats->sent().($stats->failed() > 0 ? ' (+'.$stats->failed().' '.Label::get('stats_failed_short').')' : ''), 'paper-airplane'),
                    $metric('stats_opened', $stats->opened().' · '.CampaignStats::percent($stats->openRate()), 'envelope-open'),
                    $metric('stats_clicked', $stats->clicked().' · '.CampaignStats::percent($stats->clickRate()), 'cursor-arrow-rays'),
                    $metric('stats_unsubscribed', (string) $stats->unsubscribed(), 'user-minus'),
                    $metric('stats_orders', (string) $stats->orders(), 'shopping-cart', 6),
                    $metric('stats_revenue', CampaignStats::money($stats->revenue()), 'banknotes', 6),
                ]),
                LineBreak::make(),
                Heading::make(Label::get('stats_hint', ['days' => Tracking::attributionDays()]))->h(6),
            ]),
            LineBreak::make(),
            Box::make(Label::get('stats_links'), [
                $links === []
                    ? Heading::make(Label::get('stats_no_clicks'))->h(6)
                    : TableBuilder::make([
                        Text::make(Label::get('stats_link'), 'url_html')->unescape(),
                        Number::make(Label::get('stats_clicks'), 'clicks'),
                        Number::make(Label::get('stats_people'), 'people'),
                    ], $links)->simple()->preview(),
            ]),
            LineBreak::make(),
            Box::make(Label::get('stats_recipients'), [
                TableBuilder::make([
                    Text::make(Label::get('email'), 'email'),
                    Text::make(Label::get('name'), 'name'),
                    Text::make(Label::get('stats_sent'), 'sent'),
                    Text::make(Label::get('stats_opened'), 'opened'),
                    Text::make(Label::get('stats_clicks'), 'clicks'),
                    Text::make(Label::get('stats_orders'), 'orders'),
                    Text::make(Label::get('stats_revenue'), 'revenue'),
                ], $recipients)->simple()->preview(),
            ]),
        ];
    }

    private function campaign(): Campaign
    {
        $item = $this->getResourceOrFail()->getItem();

        if (! $item instanceof Campaign) {
            abort(404);
        }

        return $item;
    }
}
