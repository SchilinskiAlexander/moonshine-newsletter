<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Console;

use Illuminate\Console\Command;
use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignClick;
use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignConversion;
use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignSend;

/**
 * Löscht Statistikdaten (Öffnungen, Klicks, zugeordnete Bestellungen) nach Ablauf der
 * Aufbewahrungsfrist (`moonshine-newsletter.tracking.retention_months`, siehe Datenschutzerklärung).
 */
final class PruneTracking extends Command
{
    protected $signature = 'newsletter:prune-tracking';

    protected $description = 'Löscht alte Öffnungs-, Klick- und Bestelldaten der Newsletter-Statistik';

    public function handle(): int
    {
        $before = now()->subMonths(max(1, (int) config('moonshine-newsletter.tracking.retention_months', 24)));

        $clicks = CampaignClick::query()->where('created_at', '<', $before)->delete();
        $conversions = CampaignConversion::query()->where('created_at', '<', $before)->delete();
        $sends = CampaignSend::query()
            ->where('sent_at', '<', $before)
            ->where(static fn ($q) => $q->whereNotNull('opened_at')->orWhereNotNull('clicked_at')->orWhereNotNull('token'))
            ->update(['token' => null, 'opened_at' => null, 'open_count' => 0, 'clicked_at' => null, 'click_count' => 0]);

        $this->info("Gelöscht: {$clicks} Klicks, {$conversions} Bestellzuordnungen, {$sends} Versände zurückgesetzt.");

        return self::SUCCESS;
    }
}
