<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineNewsletter\Enums\SubscriberStatus;

/**
 * @property int $id
 * @property string $email
 * @property string|null $name
 * @property SubscriberStatus $status
 * @property string $token
 * @property string|null $locale
 * @property int|null $user_id
 * @property string $source
 * @property string|null $consent_text
 * @property Carbon|null $requested_at
 * @property string|null $request_ip
 * @property Carbon|null $confirmed_at
 * @property string|null $confirm_ip
 * @property Carbon|null $unsubscribed_at
 * @property int|null $acy_id
 */
class Subscriber extends Model
{
    use MassPrunable;

    protected $table = 'newsletter_subscribers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => SubscriberStatus::class,
            'requested_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (Subscriber $subscriber): void {
            $subscriber->token = filled($subscriber->token ?? null) ? $subscriber->token : Str::random(40);
            $subscriber->email = mb_strtolower(trim($subscriber->email));
        });
    }

    /**
     * @return BelongsToMany<NewsletterList, $this>
     */
    public function lists(): BelongsToMany
    {
        return $this->belongsToMany(NewsletterList::class, 'newsletter_list_subscriber', 'newsletter_subscriber_id', 'newsletter_list_id')->withTimestamps();
    }

    /**
     * Unbestätigte Anmeldungen nach Ablauf der Frist.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->where('status', SubscriberStatus::Pending)
            ->where('updated_at', '<', now()->subDays((int) config('moonshine-newsletter.pending_retention_days', 30)));
    }

    public function isSubscribed(): bool
    {
        return $this->status === SubscriberStatus::Subscribed;
    }

    public function confirmationExpired(): bool
    {
        return $this->requested_at === null
            || $this->requested_at->lt(now()->subDays((int) config('moonshine-newsletter.confirm_valid_days', 7)));
    }

    public function confirmUrl(): string
    {
        return route('newsletter.confirm', ['token' => $this->token]);
    }

    public function unsubscribeUrl(): string
    {
        return route('newsletter.unsubscribe', ['token' => $this->token]);
    }

    /**
     * Vorname für die Anrede, sonst null.
     *
     * Aus dem Namensfeld das erste Wort; nichts, wenn Ziffern, Unterstriche oder @ darin vorkommen
     * oder bei importierten Altdaten nur der Teil der Adresse vor dem @ eingetragen
     * wurde. Kleinschreibung („tim“) wird zu „Tim“.
     */
    public function firstName(): ?string
    {
        $name = trim((string) $this->name);
        $local = mb_strtolower((string) strstr((string) $this->email, '@', true));
        $imported = $this->acy_id !== null;

        if ($name === '' || ($imported && mb_strtolower($name) === $local) || preg_match('/[\d_@]/', $name) === 1) {
            return null;
        }

        // Sender- und Firmennamen statt Personen („Nordlicht Sound Radio“, „Hitradio-Musterstadt“).
        if (preg_match('/radio|sound|musi[ck]|stream|records|studio|team|crew|\bfm\b|\bdj\b/iu', $name) === 1) {
            return null;
        }

        $first = (string) preg_split('/\s+/u', $name)[0];

        // Zusammengeschrieben („MaikAlbers“): nur der Vorname.
        if (preg_match('/^(\p{Lu}\p{Ll}+)\p{Lu}\p{Ll}/u', $first, $joined) === 1) {
            $first = $joined[1];
        }

        if (mb_strlen($first) < 2 || preg_match('/^\p{L}[\p{L}\'-]*$/u', $first) !== 1) {
            return null;
        }

        // Ganz klein oder ganz groß („tim“, „MARK“): normal schreiben.
        if ($first === mb_strtolower($first) || $first === mb_strtoupper($first)) {
            return mb_convert_case($first, MB_CASE_TITLE);
        }

        // Sonst nur übliche Schreibweise („Eva“, „Kai-Uwe“); wild gemischt ist Zufall („CSiOWWKkYg“).
        return preg_match('/^\p{Lu}\p{Ll}+(?:[\'-]\p{Lu}?\p{Ll}+)*$/u', $first) === 1 ? $first : null;
    }

    /**
     * IPv4: letztes Oktett, IPv6: alles nach /48 auf 0 setzen.
     */
    public static function anonymizeIp(?string $ip): ?string
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $packed = (string) inet_pton($ip);
        $mask = strlen($packed) === 4
            ? "\xff\xff\xff\x00"
            : str_repeat("\xff", 6).str_repeat("\x00", 10);

        return (string) inet_ntop($packed & $mask);
    }
}
