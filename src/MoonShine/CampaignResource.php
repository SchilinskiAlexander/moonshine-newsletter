<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\MoonShine;

use MoonShine\Laravel\Fields\Relationships\BelongsToMany;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineNewsletter\Enums\CampaignStatus;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;
use SchilinskiAlexander\MoonShineNewsletter\Models\NewsletterList;
use SchilinskiAlexander\MoonShineNewsletter\Support\CampaignStats;

/**
 * Newsletter-Kampagnen: schreiben, testen, senden oder planen.
 *
 * @extends ModelResource<Campaign>
 */
#[Icon('paper-airplane')]
#[Group('moonshine-newsletter::newsletter.admin.menu', 'paper-airplane', translatable: true)]
#[Order(50)]
class CampaignResource extends ModelResource
{
    protected string $model = Campaign::class;

    protected string $column = 'subject';

    public function getTitle(): string
    {
        return Label::get('campaigns');
    }

    protected function pages(): array
    {
        return [
            IndexPage::class,
            CampaignFormPage::class,
            CampaignDetailPage::class,
        ];
    }

    protected function indexFields(): iterable
    {
        return [
            Date::make(Label::get('sent_at'), 'sent_at')->format('d.m.Y H:i')->sortable(),
            Text::make(Label::get('subject'), 'subject'),
            Enum::make(Label::get('status'), 'status')->attach(CampaignStatus::class),
            Date::make(Label::get('scheduled_at'), 'scheduled_at')->format('d.m.Y H:i'),
            Number::make(Label::get('recipients'), 'recipients_count'),
            // Statistik je Kampagne (ausführlich auf der Detailseite).
            Text::make(Label::get('stats_open_rate'), 'id', static fn (Campaign $campaign): string => CampaignStats::percent((new CampaignStats($campaign))->openRate())),
            Text::make(Label::get('stats_click_rate'), 'id', static fn (Campaign $campaign): string => CampaignStats::percent((new CampaignStats($campaign))->clickRate())),
            Text::make(Label::get('stats_revenue'), 'id', static fn (Campaign $campaign): string => CampaignStats::money((new CampaignStats($campaign))->revenue())),
        ];
    }

    protected function formFields(): iterable
    {
        return [
            // Unverändert speichern (HTML im Inhalt, „&“ im Betreff); ausgegeben wird escaped bzw. als Markdown.
            Text::make(Label::get('subject'), 'subject')->required()->escapeOnApply(self::raw(...)),
            Text::make(Label::get('preheader'), 'preheader')->hint(Label::get('preheader_hint'))->escapeOnApply(self::raw(...)),
            BelongsToMany::make(
                Label::get('lists'),
                'lists',
                formatted: static fn (NewsletterList $list): string => $list->name,
                resource: NewsletterListResource::class,
            )->selectMode(),
            Textarea::make(Label::get('content'), 'content')
                ->required()
                ->hint(Label::get('content_hint'))
                ->customAttributes(['rows' => 20])
                ->escapeOnApply(self::raw(...)),
            Date::make(Label::get('scheduled_at'), 'scheduled_at')->withTime()->nullable()->hint(Label::get('scheduled_at_hint')),
        ];
    }

    protected function detailFields(): iterable
    {
        return [
            Text::make(Label::get('subject'), 'subject'),
            Enum::make(Label::get('status'), 'status')->attach(CampaignStatus::class),
            BelongsToMany::make(
                Label::get('lists'),
                'lists',
                formatted: static fn (NewsletterList $list): string => $list->name,
                resource: NewsletterListResource::class,
            )->inLine(', '),
            Date::make(Label::get('scheduled_at'), 'scheduled_at')->format('d.m.Y H:i'),
            Date::make(Label::get('sent_at'), 'sent_at')->format('d.m.Y H:i'),
            Number::make(Label::get('recipients'), 'recipients_count'),
            Number::make(Label::get('sent'), 'id', static fn (Campaign $campaign): int => $campaign->sentCount()),
            Number::make(Label::get('failed'), 'id', static fn (Campaign $campaign): int => $campaign->failedCount()),
        ];
    }

    private static function raw(): bool
    {
        return false;
    }
}
