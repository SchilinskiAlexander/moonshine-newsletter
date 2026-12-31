<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $is_default
 * @property int|null $acy_id
 */
class NewsletterList extends Model
{
    protected $table = 'newsletter_lists';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    /**
     * @return BelongsToMany<Subscriber, $this>
     */
    public function subscribers(): BelongsToMany
    {
        return $this->belongsToMany(Subscriber::class, 'newsletter_list_subscriber', 'newsletter_list_id', 'newsletter_subscriber_id')->withTimestamps();
    }

    /**
     * Standardlisten; gibt es keine, wird eine angelegt.
     *
     * @return list<int>
     */
    public static function defaultIds(): array
    {
        $ids = self::query()->where('is_default', true)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        if ($ids === []) {
            $ids = [self::query()->create(['name' => (string) __('moonshine-newsletter::newsletter.default_list'), 'is_default' => true])->id];
        }

        return array_values($ids);
    }
}
