<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter;

use Illuminate\Support\Facades\Mail;
use SchilinskiAlexander\MoonShineNewsletter\Mail\DownloadMail;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;

/**
 * Downloads als Dankeschön für die Newsletter-Anmeldung (Konfiguration `moonshine-newsletter.downloads`).
 * Die Anmeldung merkt sich den Download in `source` („download:<schlüssel>“).
 */
final class Downloads
{
    public const string SOURCE_PREFIX = 'download:';

    /**
     * @return array{key: string, title: string, url: string}|null
     */
    public static function find(?string $key): ?array
    {
        if ($key === null || $key === '') {
            return null;
        }

        $download = config('moonshine-newsletter.downloads.'.$key);

        if (! is_array($download) || ! is_string($download['url'] ?? null) || $download['url'] === '') {
            return null;
        }

        return [
            'key' => $key,
            'title' => (string) ($download['title'] ?? $key),
            'url' => $download['url'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        $downloads = config('moonshine-newsletter.downloads', []);

        return is_array($downloads) ? array_values(array_filter(array_keys($downloads), 'is_string')) : [];
    }

    public static function source(string $key): string
    {
        return self::SOURCE_PREFIX.$key;
    }

    /**
     * Download, mit dem sich der Abonnent angemeldet hat.
     *
     * @return array{key: string, title: string, url: string}|null
     */
    public static function of(Subscriber $subscriber): ?array
    {
        return str_starts_with($subscriber->source, self::SOURCE_PREFIX)
            ? self::find(substr($subscriber->source, strlen(self::SOURCE_PREFIX)))
            : null;
    }

    /**
     * @param  array{key: string, title: string, url: string}  $download
     */
    public static function send(Subscriber $subscriber, array $download): void
    {
        Mail::to($subscriber->email)->queue(new DownloadMail($subscriber, $download));
    }
}
