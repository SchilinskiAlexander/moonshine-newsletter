<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cookie;
use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignSend;
use SchilinskiAlexander\MoonShineNewsletter\Support\Tracking;

/**
 * Erfasst Öffnungen (unsichtbares Bild) und Klicks (Weiterleitung) je Versand.
 */
final class TrackingController extends Controller
{
    /** Transparentes 1×1-GIF. */
    private const PIXEL = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    public function open(string $token): Response
    {
        $send = CampaignSend::query()->where('token', $token)->first();

        if ($send !== null) {
            $send->forceFill([
                'opened_at' => $send->opened_at ?? now(),
                'open_count' => $send->open_count + 1,
            ])->save();
        }

        return response((string) base64_decode(self::PIXEL), 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function click(Request $request, string $token): RedirectResponse
    {
        $url = $request->string('u')->value();

        if (! Tracking::valid($token, $url, $request->string('s')->value())) {
            return redirect('/');
        }

        $send = CampaignSend::query()->where('token', $token)->first();

        if ($send !== null) {
            $now = now();
            $send->clicks()->create(['url' => mb_substr($url, 0, 2048)]);
            // Wer klickt, hat geöffnet (auch wenn Bilder blockiert waren).
            $send->forceFill([
                'opened_at' => $send->opened_at ?? $now,
                'clicked_at' => $send->clicked_at ?? $now,
                'click_count' => $send->click_count + 1,
            ])->save();

            Cookie::queue(Tracking::COOKIE, (string) $send->id, Tracking::attributionDays() * 24 * 60);
        }

        return redirect()->away($url);
    }
}
