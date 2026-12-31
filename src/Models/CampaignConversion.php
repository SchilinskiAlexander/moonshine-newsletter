<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Bestellung, die einem Newsletter-Klick zugerechnet wird.
 *
 * @property int $id
 * @property int $newsletter_send_id
 * @property int $order_id
 * @property string|null $order_number
 * @property int $total Brutto in Cent
 * @property string $currency
 * @property Carbon|null $created_at
 */
class CampaignConversion extends Model
{
    protected $table = 'newsletter_conversions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<CampaignSend, $this>
     */
    public function send(): BelongsTo
    {
        return $this->belongsTo(CampaignSend::class, 'newsletter_send_id');
    }
}
