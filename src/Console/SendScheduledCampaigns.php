<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Console;

use Illuminate\Console\Command;
use SchilinskiAlexander\MoonShineNewsletter\Enums\CampaignStatus;
use SchilinskiAlexander\MoonShineNewsletter\Jobs\SendCampaign;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;

/**
 * Startet geplante Kampagnen, deren Zeitpunkt erreicht ist (minütlich über den Scheduler).
 */
final class SendScheduledCampaigns extends Command
{
    protected $signature = 'newsletter:send-scheduled';

    protected $description = 'Startet den Versand geplanter Newsletter';

    public function handle(): int
    {
        $campaigns = Campaign::query()
            ->where('status', CampaignStatus::Scheduled)
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($campaigns as $campaign) {
            $campaign->forceFill(['status' => CampaignStatus::Sending])->save();
            SendCampaign::dispatch($campaign->id);
            $this->info("Kampagne {$campaign->id} gestartet: {$campaign->subject}");
        }

        return self::SUCCESS;
    }
}
