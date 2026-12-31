<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineNewsletter\Enums\CampaignStatus;
use SchilinskiAlexander\MoonShineNewsletter\Enums\SubscriberStatus;

/**
 * Newsletter-Ausgabe.
 *
 * @property int $id
 * @property string $subject
 * @property string|null $preheader
 * @property string $content
 * @property CampaignStatus $status
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $started_at
 * @property Carbon|null $sent_at
 * @property int $recipients_count
 */
class Campaign extends Model
{
    protected $table = 'newsletter_campaigns';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'sent_at' => 'datetime',
            'recipients_count' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<NewsletterList, $this>
     */
    public function lists(): BelongsToMany
    {
        return $this->belongsToMany(NewsletterList::class, 'newsletter_campaign_list', 'newsletter_campaign_id', 'newsletter_list_id');
    }

    /**
     * @return HasMany<CampaignSend, $this>
     */
    public function sends(): HasMany
    {
        return $this->hasMany(CampaignSend::class, 'newsletter_campaign_id');
    }

    /**
     * Bestätigte Abonnenten der gewählten Listen (jede Adresse einmal).
     *
     * @return Builder<Subscriber>
     */
    public function recipients(): Builder
    {
        $listIds = $this->lists()->pluck('newsletter_lists.id');

        return Subscriber::query()
            ->where('status', SubscriberStatus::Subscribed)
            ->whereHas('lists', static fn (Builder $query) => $query->whereIn('newsletter_lists.id', $listIds));
    }

    public function contentHtml(): string
    {
        // Inhalt pflegen nur Admins; Markdown mit erlaubtem HTML.
        return Str::markdown(self::buttons($this->content), ['html_input' => 'allow', 'allow_unsafe_links' => false]);
    }

    /**
     * Knöpfe als eigene Zeile: `{button: Zum Shop | https://example.com/}`.
     * Wird zur Tabelle wie bei Laravels Mail-Knopf (auch in Outlook als Knopf dargestellt).
     */
    public static function buttons(string $content): string
    {
        // Formulare schicken Windows-Zeilenenden (\r\n); sonst passt `$` nicht.
        $content = str_replace(["\r\n", "\r"], "\n", $content);

        return (string) preg_replace_callback(
            '/^[ \t]*\{button:\s*(.+?)\s*\|\s*(https?:\/\/[^\s}]+)\s*\}[ \t]*$/mu',
            // Leerzeilen davor und danach: eigener HTML-Block, auch direkt nach einer Liste.
            static fn (array $m): string => "\n".'<table class="action" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr><td align="center">'
                .'<table border="0" cellpadding="0" cellspacing="0" role="presentation"><tr><td>'
                .'<a href="'.e($m[2]).'" class="button button-primary" target="_blank" rel="noopener">'.e($m[1]).'</a>'
                .'</td></tr></table></td></tr></table>'."\n",
            $content,
        );
    }

    public function sentCount(): int
    {
        return $this->sends()->whereNotNull('sent_at')->count();
    }

    public function failedCount(): int
    {
        return $this->sends()->whereNotNull('failed_at')->count();
    }
}
