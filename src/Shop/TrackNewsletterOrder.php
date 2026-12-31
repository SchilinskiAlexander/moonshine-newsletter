<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Shop;

use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignConversion;
use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignSend;
use SchilinskiAlexander\MoonShineNewsletter\Support\Tracking;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;

/**
 * Rechnet eine Bestellung dem Newsletter zu, wenn kurz vorher ein Link geklickt wurde:
 * per Cookie aus dem Klick, sonst über dieselbe E-Mail-Adresse (anderes Gerät).
 */
final class TrackNewsletterOrder
{
    public function handle(OrderPlaced $event): void
    {
        if (! Tracking::enabled()) {
            return;
        }

        $order = $event->order;
        $since = now()->subDays(Tracking::attributionDays());

        $send = $this->fromCookie($since) ?? CampaignSend::query()
            ->whereNotNull('clicked_at')
            ->where('clicked_at', '>=', $since)
            ->whereHas('subscriber', static fn ($q) => $q->where('email', mb_strtolower(trim($order->email))))
            ->latest('clicked_at')
            ->first();

        if ($send === null) {
            return;
        }

        CampaignConversion::query()->firstOrCreate(['order_id' => $order->id], [
            'newsletter_send_id' => $send->id,
            'order_number' => $order->number,
            'total' => $order->total,
            'currency' => $order->currency,
        ]);
    }

    private function fromCookie(\DateTimeInterface $since): ?CampaignSend
    {
        $id = (int) request()->cookie(Tracking::COOKIE);

        if ($id <= 0) {
            return null;
        }

        return CampaignSend::query()
            ->whereKey($id)
            ->where('clicked_at', '>=', $since)
            ->first();
    }
}
