<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use SchilinskiAlexander\MoonShineNewsletter\Enums\CampaignStatus;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;

/**
 * Legt die Empfänger einer Kampagne fest und verteilt den Versand auf
 * Pakete mit Pause (Limits des Mailservers).
 */
final class SendCampaign implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public readonly int $campaignId) {}

    public function handle(): void
    {
        $campaign = Campaign::query()->find($this->campaignId);

        if ($campaign === null || $campaign->status === CampaignStatus::Sent) {
            return;
        }

        $campaign->forceFill(['status' => CampaignStatus::Sending, 'started_at' => $campaign->started_at ?? now()])->save();

        // Empfänger einmalig festhalten; Wiederholungen legen keine Doppelten an.
        $campaign->recipients()->select('newsletter_subscribers.id')->orderBy('newsletter_subscribers.id')
            ->chunkById(500, static function ($subscribers) use ($campaign): void {
                $now = now();
                DB::table('newsletter_sends')->insertOrIgnore($subscribers->map(static fn ($subscriber): array => [
                    'newsletter_campaign_id' => $campaign->id,
                    'newsletter_subscriber_id' => $subscriber->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            }, 'newsletter_subscribers.id', 'id');

        $campaign->forceFill(['recipients_count' => $campaign->sends()->count()])->save();

        $size = max(1, (int) config('moonshine-newsletter.batch_size', 50));
        $delay = max(0, (int) config('moonshine-newsletter.batch_delay_seconds', 120));
        $batch = 0;

        $campaign->sends()->whereNull('sent_at')->whereNull('failed_at')->orderBy('id')
            ->chunkById($size, function ($sends) use (&$batch, $delay): void {
                SendCampaignBatch::dispatch($this->campaignId, $sends->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all())
                    ->delay(now()->addSeconds($batch * $delay));
                $batch++;
            });

        if ($batch === 0) {
            SendCampaignBatch::finishIfDone($campaign);
        }
    }
}
