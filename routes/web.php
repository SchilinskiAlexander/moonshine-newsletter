<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineNewsletter\Http\Controllers\NewsletterController;
use SchilinskiAlexander\MoonShineNewsletter\Http\Controllers\TrackingController;

Route::middleware('web')
    ->prefix(trim((string) config('moonshine-newsletter.path', 'newsletter'), '/'))
    ->name('newsletter.')
    ->group(static function (): void {
        $token = '[A-Za-z0-9]{40}';

        Route::get('/', [NewsletterController::class, 'show'])->name('show');
        Route::post('/', [NewsletterController::class, 'store'])->middleware('throttle:5,1')->name('store');

        Route::get('bestaetigen/{token}', [NewsletterController::class, 'confirmShow'])->where('token', $token)->name('confirm');
        Route::post('bestaetigen/{token}', [NewsletterController::class, 'confirm'])->where('token', $token)->name('confirm.store');

        Route::get('abmelden/{token}', [NewsletterController::class, 'unsubscribeShow'])->where('token', $token)->name('unsubscribe');
        // Ohne CSRF: Mailprogramme melden per One-Click ab (RFC 8058); das Token im Link reicht.
        Route::post('abmelden/{token}', [NewsletterController::class, 'unsubscribe'])
            ->where('token', $token)
            ->withoutMiddleware(ValidateCsrfToken::class)
            ->name('unsubscribe.store');
    });

// Statistik: Klick (setzt Cookie für die Kaufzuordnung) und Öffnungs-Bild (ohne Sitzung).
Route::prefix(trim((string) config('moonshine-newsletter.path', 'newsletter'), '/'))
    ->name('newsletter.')
    ->group(static function (): void {
        Route::get('c/{token}', [TrackingController::class, 'click'])
            ->middleware('web')
            ->where('token', '[A-Za-z0-9]{40}')
            ->name('click');
        Route::get('o/{token}.gif', [TrackingController::class, 'open'])
            ->where('token', '[A-Za-z0-9]{40}')
            ->name('open');
    });
