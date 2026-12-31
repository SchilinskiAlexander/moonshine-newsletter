<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\MoonShine;

/**
 * Beschriftungen im Admin.
 */
final class Label
{
    /**
     * @param  array<string, mixed>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        return (string) __("moonshine-newsletter::newsletter.admin.{$key}", $replace);
    }
}
