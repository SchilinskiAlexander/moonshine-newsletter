<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Versand einer Kampagne an einen Abonnenten.
 *
 * @property int $id
 * @property int $newsletter_campaign_id
 * @property int $newsletter_subscriber_id
 * @property Carbon|null $sent_at
 * @property Carbon|null $failed_at
 * @property string|null $error
 * @property string|null $token Kennung für Öffnungs- und Klick-Links
 * @property Carbon|null $opened_at
 * @property int $open_count
 * @property Carbon|null $clicked_at
 * @property int $click_count
 * @property-read Subscriber|null $subscriber
 */
class CampaignSend extends Model
{
    protected $table = 'newsletter_sends';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
            'opened_at' => 'datetime',
            'clicked_at' => 'datetime',
            'open_count' => 'integer',
            'click_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class, 'newsletter_subscriber_id');
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'newsletter_campaign_id');
    }

    /**
     * Kennung für Öffnungs- und Klick-Links; wird beim ersten Bedarf angelegt.
     */
    public function trackingToken(): string
    {
        if ($this->token === null) {
            $this->forceFill(['token' => Str::random(40)])->save();
        }

        return (string) $this->token;
    }

    /**
     * @return HasMany<CampaignClick, $this>
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(CampaignClick::class, 'newsletter_send_id');
    }

    /**
     * @return HasMany<CampaignConversion, $this>
     */
    public function conversions(): HasMany
    {
        return $this->hasMany(CampaignConversion::class, 'newsletter_send_id');
    }
}
