<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\MoonShine;

use MoonShine\Laravel\Fields\Relationships\BelongsToMany;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineNewsletter\Enums\SubscriberStatus;
use SchilinskiAlexander\MoonShineNewsletter\Models\NewsletterList;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;

/**
 * Abonnenten: ansehen, Listen und Status ändern (z. B. Abmeldung auf Zuruf), löschen.
 * Neue Abonnenten nur über das Formular, die Kasse oder den Import (Double-Opt-in).
 *
 * @extends ModelResource<Subscriber>
 */
#[Icon('users')]
#[Group('moonshine-newsletter::newsletter.admin.menu', 'paper-airplane', translatable: true)]
#[Order(51)]
class SubscriberResource extends ModelResource
{
    protected string $model = Subscriber::class;

    protected string $column = 'email';

    /** @var list<string> */
    protected array $with = ['lists'];

    public function getTitle(): string
    {
        return Label::get('subscribers');
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::VIEW, Action::UPDATE, Action::DELETE, Action::MASS_DELETE]);
    }

    protected function pages(): array
    {
        return [
            SubscriberIndexPage::class,
            FormPage::class,
            DetailPage::class,
        ];
    }

    private function lists(): BelongsToMany
    {
        return BelongsToMany::make(
            Label::get('lists'),
            'lists',
            formatted: static fn (NewsletterList $list): string => $list->name,
            resource: NewsletterListResource::class,
        );
    }

    protected function indexFields(): iterable
    {
        return [
            Email::make(Label::get('email'), 'email'),
            Text::make(Label::get('name'), 'name'),
            Enum::make(Label::get('status'), 'status')->attach(SubscriberStatus::class),
            $this->lists()->inLine(', '),
            Date::make(Label::get('confirmed_at'), 'confirmed_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function detailFields(): iterable
    {
        return [
            Email::make(Label::get('email'), 'email'),
            Text::make(Label::get('name'), 'name'),
            Enum::make(Label::get('status'), 'status')->attach(SubscriberStatus::class),
            $this->lists()->inLine(', '),
            Text::make(Label::get('source'), 'source'),
            Date::make(Label::get('requested_at'), 'requested_at')->format('d.m.Y H:i:s'),
            Text::make(Label::get('request_ip'), 'request_ip'),
            Date::make(Label::get('confirmed_at'), 'confirmed_at')->format('d.m.Y H:i:s'),
            Text::make(Label::get('confirm_ip'), 'confirm_ip'),
            Date::make(Label::get('unsubscribed_at'), 'unsubscribed_at')->format('d.m.Y H:i:s'),
            Textarea::make(Label::get('consent_text'), 'consent_text'),
        ];
    }

    protected function formFields(): iterable
    {
        return [
            Text::make(Label::get('name'), 'name'),
            Enum::make(Label::get('status'), 'status')->attach(SubscriberStatus::class)->required(),
            $this->lists()->selectMode(),
        ];
    }

    protected function search(): array
    {
        return ['email', 'name'];
    }
}
