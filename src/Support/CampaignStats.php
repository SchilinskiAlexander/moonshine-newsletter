<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Support;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;

/**
 * Kennzahlen einer Kampagne: zugestellt, geöffnet, geklickt, Bestellungen und Umsatz.
 * Umsatz zählt nur bezahlte Bestellungen (Shop-Tabelle `shop_orders`, Spalte `paid_at`).
 */
final class CampaignStats
{
    /** @var array<string, int>|null */
    private ?array $totals = null;

    public function __construct(public readonly Campaign $campaign) {}

    public function sent(): int
    {
        return $this->totals()['sent'];
    }

    public function failed(): int
    {
        return $this->totals()['failed'];
    }

    public function opened(): int
    {
        return $this->totals()['opened'];
    }

    public function clicked(): int
    {
        return $this->totals()['clicked'];
    }

    public function clicks(): int
    {
        return $this->totals()['clicks'];
    }

    public function orders(): int
    {
        return $this->totals()['orders'];
    }

    /** Bezahlter Umsatz in Cent. */
    public function revenue(): int
    {
        return $this->totals()['revenue'];
    }

    public function unsubscribed(): int
    {
        return $this->totals()['unsubscribed'];
    }

    public function openRate(): float
    {
        return self::rate($this->opened(), $this->sent());
    }

    public function clickRate(): float
    {
        return self::rate($this->clicked(), $this->sent());
    }

    /**
     * Klicks je Link, meistgeklickt zuerst.
     *
     * @return list<array{url: string, clicks: int, people: int}>
     */
    public function links(): array
    {
        return array_values(DB::table('newsletter_clicks as click')
            ->join('newsletter_sends as send', 'send.id', '=', 'click.newsletter_send_id')
            ->where('send.newsletter_campaign_id', $this->campaign->id)
            ->groupBy('click.url')
            ->selectRaw('click.url, count(*) as clicks, count(distinct click.newsletter_send_id) as people')
            ->orderByDesc('clicks')
            ->get()
            ->map(static fn (object $row): array => ['url' => (string) $row->url, 'clicks' => (int) $row->clicks, 'people' => (int) $row->people])
            ->all());
    }

    /**
     * Empfänger mit Öffnungen, Klicks und Bestellungen; aktivste zuerst.
     *
     * @return list<array{email: string, name: string, sent_at: string|null, failed: bool, opened_at: string|null, opens: int, clicks: int, orders: int, revenue: int}>
     */
    public function recipients(int $limit = 1000): array
    {
        $query = DB::table('newsletter_sends as send')
            ->join('newsletter_subscribers as subscriber', 'subscriber.id', '=', 'send.newsletter_subscriber_id')
            ->leftJoin('newsletter_conversions as conversion', 'conversion.newsletter_send_id', '=', 'send.id')
            ->where('send.newsletter_campaign_id', $this->campaign->id)
            ->groupBy('send.id', 'subscriber.email', 'subscriber.name', 'send.sent_at', 'send.failed_at', 'send.opened_at', 'send.open_count', 'send.click_count')
            ->select([
                'subscriber.email', 'subscriber.name', 'send.sent_at', 'send.failed_at', 'send.opened_at', 'send.open_count', 'send.click_count',
                DB::raw('count(conversion.id) as orders'),
            ]);

        if (self::hasOrders()) {
            $query->leftJoin('shop_orders as shop_order', static function (JoinClause $join): void {
                $join->on('shop_order.id', '=', 'conversion.order_id')->whereNotNull('shop_order.paid_at');
            })->addSelect(DB::raw('coalesce(sum(shop_order.total), 0) as revenue'));
        } else {
            $query->addSelect(DB::raw('0 as revenue'));
        }

        return array_values($query
            ->orderByDesc('revenue')
            ->orderByDesc('orders')
            ->orderByDesc('send.click_count')
            ->orderByDesc('send.open_count')
            ->orderBy('subscriber.email')
            ->limit($limit)
            ->get()
            ->map(static fn (object $row): array => [
                'email' => (string) $row->email,
                'name' => (string) ($row->name ?? ''),
                'sent_at' => $row->sent_at !== null ? (string) $row->sent_at : null,
                'failed' => $row->failed_at !== null,
                'opened_at' => $row->opened_at !== null ? (string) $row->opened_at : null,
                'opens' => (int) $row->open_count,
                'clicks' => (int) $row->click_count,
                'orders' => (int) $row->orders,
                'revenue' => (int) $row->revenue,
            ])
            ->all());
    }

    public static function money(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.').' €';
    }

    public static function percent(float $rate): string
    {
        return number_format($rate, 1, ',', '.').' %';
    }

    /**
     * @return array<string, int>
     */
    private function totals(): array
    {
        if ($this->totals !== null) {
            return $this->totals;
        }

        $row = DB::table('newsletter_sends')
            ->where('newsletter_campaign_id', $this->campaign->id)
            ->selectRaw('
                sum(case when sent_at is not null then 1 else 0 end) as sent,
                sum(case when failed_at is not null then 1 else 0 end) as failed,
                sum(case when sent_at is not null and opened_at is not null then 1 else 0 end) as opened,
                sum(case when sent_at is not null and clicked_at is not null then 1 else 0 end) as clicked,
                coalesce(sum(click_count), 0) as clicks
            ')
            ->first();

        $conversions = DB::table('newsletter_conversions as conversion')
            ->join('newsletter_sends as send', 'send.id', '=', 'conversion.newsletter_send_id')
            ->where('send.newsletter_campaign_id', $this->campaign->id);

        $revenue = self::hasOrders()
            ? (int) (clone $conversions)
                ->join('shop_orders as shop_order', 'shop_order.id', '=', 'conversion.order_id')
                ->whereNotNull('shop_order.paid_at')
                ->sum('shop_order.total')
            : 0;

        // Abmeldungen bis 7 Tage nach dem Versandstart.
        $start = $this->campaign->started_at ?? $this->campaign->sent_at;
        $unsubscribed = $start === null ? 0 : DB::table('newsletter_sends as send')
            ->join('newsletter_subscribers as subscriber', 'subscriber.id', '=', 'send.newsletter_subscriber_id')
            ->where('send.newsletter_campaign_id', $this->campaign->id)
            ->whereNotNull('send.sent_at')
            ->whereBetween('subscriber.unsubscribed_at', [$start, $start->copy()->addDays(7)])
            ->count();

        return $this->totals = [
            'sent' => (int) ($row->sent ?? 0),
            'failed' => (int) ($row->failed ?? 0),
            'opened' => (int) ($row->opened ?? 0),
            'clicked' => (int) ($row->clicked ?? 0),
            'clicks' => (int) ($row->clicks ?? 0),
            'orders' => (clone $conversions)->count(),
            'revenue' => $revenue,
            'unsubscribed' => $unsubscribed,
        ];
    }

    private static function rate(int $part, int $total): float
    {
        return $total > 0 ? round($part / $total * 100, 1) : 0.0;
    }

    private static function hasOrders(): bool
    {
        static $has = null;

        return $has ??= Schema::hasTable('shop_orders') && Schema::hasColumn('shop_orders', 'paid_at');
    }
}
