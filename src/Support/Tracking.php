<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Support;

use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignSend;

/**
 * Öffnungs-Bild und Klick-Links für Newsletter-Mails.
 *
 * Klick-Links sind signiert (URL + Token mit dem App-Schlüssel), damit die
 * Weiterleitung nicht für fremde Ziele missbraucht werden kann.
 */
final class Tracking
{
    public const COOKIE = 'newsletter_ref';

    public static function enabled(): bool
    {
        return (bool) config('moonshine-newsletter.tracking.enabled', true);
    }

    public static function attributionDays(): int
    {
        return max(1, (int) config('moonshine-newsletter.tracking.attribution_days', 3));
    }

    /**
     * Alle http(s)-Links im HTML auf die Klick-Adresse umschreiben und das Öffnungs-Bild anhängen.
     */
    public static function apply(string $html, CampaignSend $send): string
    {
        $token = $send->trackingToken();

        $html = (string) preg_replace_callback(
            '/href="(https?:\/\/[^"]+)"/i',
            static fn (array $m): string => 'href="'.e(self::clickUrl($token, html_entity_decode($m[1], ENT_QUOTES))).'"',
            $html,
        );

        return $html.'<img src="'.e(route('newsletter.open', ['token' => $token])).'" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0">';
    }

    public static function clickUrl(string $token, string $url): string
    {
        return route('newsletter.click', ['token' => $token, 'u' => $url, 's' => self::signature($token, $url)]);
    }

    public static function signature(string $token, string $url): string
    {
        return substr(hash_hmac('sha256', $token.'|'.$url, (string) config('app.key')), 0, 20);
    }

    public static function valid(string $token, string $url, string $signature): bool
    {
        return preg_match('/^https?:\/\//i', $url) === 1
            && hash_equals(self::signature($token, $url), $signature);
    }
}
