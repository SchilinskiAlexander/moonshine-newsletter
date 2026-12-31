<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\MoonShine;

use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineNewsletter\Models\NewsletterList;

/**
 * @extends ModelResource<NewsletterList>
 */
#[Icon('queue-list')]
#[Group('moonshine-newsletter::newsletter.admin.menu', 'paper-airplane', translatable: true)]
#[Order(52)]
class NewsletterListResource extends ModelResource
{
    protected string $model = NewsletterList::class;

    protected bool $createInModal = true;

    protected bool $editInModal = true;

    protected string $column = 'name';

    public function getTitle(): string
    {
        return Label::get('lists');
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        return $builder->withCount(['subscribers' => static fn (Builder $query) => $query->where('status', 'subscribed')]);
    }

    protected function indexFields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make(Label::get('name'), 'name'),
            Number::make(Label::get('subscribers_count'), 'subscribers_count'),
            Switcher::make(Label::get('is_default'), 'is_default'),
        ];
    }

    protected function formFields(): iterable
    {
        return [
            Text::make(Label::get('name'), 'name')->required(),
            Textarea::make(Label::get('description'), 'description'),
            Switcher::make(Label::get('is_default'), 'is_default')->hint(Label::get('is_default_hint')),
        ];
    }

    protected function detailFields(): iterable
    {
        return $this->indexFields();
    }
}
