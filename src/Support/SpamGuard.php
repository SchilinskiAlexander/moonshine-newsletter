<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use SchilinskiAlexander\MoonShineNewsletter\Contracts\NewsletterEmailCheck;

/**
 * Schutz der Anmeldung ohne externe Dienste. Bots sollen weder die Liste füllen noch über das
 * Formular Bestätigungsmails an fremde Adressen auslösen:
 * – Honeypot: unsichtbares Feld, das nur Bots ausfüllen;
 * – Ausfüllzeit: verschlüsselter Zeitstempel, zu schnell oder zu alt wird verworfen;
 * – JavaScript-Nachweis: ein Feld, das erst das Skript im Browser bei Bedienung setzt;
 * – Adresse über NewsletterEmailCheck (z. B. Wegwerf-Postfächer);
 * – Anmeldungen je IP-Adresse und Tag.
 */
final class SpamGuard
{
    public const string HONEYPOT_FIELD = 'website';

    public const string TIMESTAMP_FIELD = '_started';

    public const string JS_FIELD = '_human';

    public function __construct(private readonly NewsletterEmailCheck $emails) {}

    /**
     * Verschlüsselter Zeitstempel für das Formular (nicht manipulierbar).
     */
    public static function timestamp(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    /**
     * Wert, den das Skript im Browser in das JavaScript-Feld schreibt.
     */
    public static function jsToken(string $timestamp): string
    {
        return substr(hash('sha256', $timestamp), 0, 16);
    }

    /**
     * Grund, die Anmeldung zu verwerfen, sonst null. Zählt die Anmeldung für die Tagesgrenze.
     */
    public function check(Request $request): ?string
    {
        if (! (bool) config('moonshine-newsletter.spam.enabled', true)) {
            return null;
        }

        if (filled($request->input(self::HONEYPOT_FIELD))) {
            return 'honeypot';
        }

        $timestamp = (string) $request->input(self::TIMESTAMP_FIELD);
        $started = $this->startedAt($timestamp);

        if ($started === null) {
            return 'timestamp';
        }

        $elapsed = now()->getTimestamp() - $started;

        if ($elapsed < (int) config('moonshine-newsletter.spam.min_seconds', 2)) {
            return 'too_fast';
        }

        if ($elapsed > (int) config('moonshine-newsletter.spam.max_age_hours', 24) * 3600) {
            return 'expired';
        }

        if ((bool) config('moonshine-newsletter.spam.require_js', true)
            && ! hash_equals(self::jsToken($timestamp), (string) $request->input(self::JS_FIELD))) {
            return 'no_js';
        }

        if ($this->emails->reason((string) $request->input('email')) !== null) {
            return 'email';
        }

        $key = 'newsletter-form:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, (int) config('moonshine-newsletter.spam.per_ip_per_day', 5))) {
            return 'rate_limit';
        }

        RateLimiter::hit($key, 86400);

        return null;
    }

    private function startedAt(string $value): ?int
    {
        if ($value === '') {
            return null;
        }

        try {
            $timestamp = Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }

        return ctype_digit($timestamp) ? (int) $timestamp : null;
    }
}
