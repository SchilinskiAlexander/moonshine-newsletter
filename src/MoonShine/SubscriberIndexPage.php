<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\MoonShine;

use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\QueryTags\QueryTag;
use SchilinskiAlexander\MoonShineNewsletter\Enums\SubscriberStatus;

/**
 * @extends IndexPage<SubscriberResource>
 */
class SubscriberIndexPage extends IndexPage
{
    /**
     * @return list<\MoonShine\Crud\QueryTags\QueryTag>
     */
    protected function queryTags(): array
    {
        return array_map(
            static fn (SubscriberStatus $status) => QueryTag::make(
                $status->toString(),
                static fn (Builder $query): Builder => $query->where('status', $status),
            ),
            SubscriberStatus::cases(),
        );
    }
}
