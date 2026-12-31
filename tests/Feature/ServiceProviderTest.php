<?php

declare(strict_types=1);
use SchilinskiAlexander\MoonShineNewsletter\Providers\NewsletterServiceProvider;

it('lädt die Paket-Konfiguration', function (): void {
    expect(config('moonshine-newsletter'))->toBeArray();
});

it('lädt die deutschen Übersetzungen', function (): void {
    expect(__('moonshine-newsletter::messages.title'))->toBe('Newsletter');
});

it('trägt Erweiterungen bei gecachter Config nicht doppelt ein', function (): void {
    // Wie nach config:cache: Die Config enthält die Einträge schon, boot() läuft trotzdem erneut.
    $provider = app()->getProvider(NewsletterServiceProvider::class);
    app()->call([$provider, 'boot']);
    app()->call([$provider, 'boot']);

    foreach (['moonshine-seo.noindex_routes'] as $key) {
        $values = (array) config($key);
        expect($values)->not->toBeEmpty()->and($values)->toBe(array_values(array_unique($values)));
    }
});
