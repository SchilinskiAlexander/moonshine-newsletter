<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use SchilinskiAlexander\MoonShineNewsletter\Support\SpamGuard;
use SchilinskiAlexander\MoonShineNewsletter\Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Unit');

/**
 * Felder des Spamschutzes, wie sie ein Browser nach zehn Sekunden Bedienung abschickt.
 *
 * @return array<string, string>
 */
function guardFields(): array
{
    $timestamp = Crypt::encryptString((string) (now()->getTimestamp() - 10));

    return [
        SpamGuard::TIMESTAMP_FIELD => $timestamp,
        SpamGuard::JS_FIELD => SpamGuard::jsToken($timestamp),
    ];
}
