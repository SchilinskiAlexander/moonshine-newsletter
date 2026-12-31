<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineNewsletter\Enums\CampaignStatus;
use SchilinskiAlexander\MoonShineNewsletter\Mail\CampaignMail;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;
use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignSend;
use Throwable;

/**
 * Verschickt ein Paket. Bereits versendete Einträge werden übersprungen,
 * Abmeldungen seit dem Start ebenfalls.
 */
final class SendCampaignBatch implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /**
     * @param  list<int>  $sendIds
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly array $sendIds,
    ) {}

    public function handle(): void
    {
        $campaign = Campaign::query()->find($this->campaignId);

        if ($campaign === null) {
            return;
        }

        $sends = CampaignSend::query()
            ->whereIn('id', $this->sendIds)
            ->whereNull('sent_at')
            ->whereNull('failed_at')
            ->with('subscriber')
            ->get();

        foreach ($sends as $send) {
            $subscriber = $send->subscriber;

            if ($subscriber === null || ! $subscriber->isSubscribed()) {
                $send->forceFill(['failed_at' => now(), 'error' => 'not subscribed'])->save();

                continue;
            }

            try {
                Mail::to($subscriber->email, $subscriber->name)->send(new CampaignMail($campaign, $subscriber, $send));
                $send->forceFill(['sent_at' => now()])->save();
            } catch (Throwable $exception) {
                report($exception);
                $send->forceFill(['failed_at' => now(), 'error' => Str::limit($exception->getMessage(), 250, '')])->save();
            }
        }

        self::finishIfDone($campaign);
    }

    public static function finishIfDone(Campaign $campaign): void
    {
        $open = $campaign->sends()->whereNull('sent_at')->whereNull('failed_at')->exists();

        if (! $open && $campaign->status !== CampaignStatus::Sent) {
            $campaign->forceFill(['status' => CampaignStatus::Sent, 'sent_at' => now()])->save();
        }
    }
}
