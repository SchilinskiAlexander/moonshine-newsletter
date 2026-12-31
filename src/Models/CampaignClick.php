<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ein Klick auf einen Link in einer Newsletter-Mail.
 *
 * @property int $id
 * @property int $newsletter_send_id
 * @property string $url
 * @property Carbon|null $created_at
 */
class CampaignClick extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'newsletter_clicks';

    protected $guarded = ['id'];

    /**
     * @return BelongsTo<CampaignSend, $this>
     */
    public function send(): BelongsTo
    {
        return $this->belongsTo(CampaignSend::class, 'newsletter_send_id');
    }
}
