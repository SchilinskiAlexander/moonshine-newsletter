<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use SchilinskiAlexander\MoonShineNewsletter\Downloads;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;
use SchilinskiAlexander\MoonShineNewsletter\Subscriptions;
use SchilinskiAlexander\MoonShineNewsletter\Support\SpamGuard;

final class NewsletterController
{
    public function show(): View
    {
        return $this->page('moonshine-newsletter::page');
    }

    public function store(Request $request, Subscriptions $subscriptions, SpamGuard $guard): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['nullable', 'string', 'max:100'],
            'privacy' => ['accepted'],
            'download' => ['nullable', 'string', Rule::in(Downloads::keys())],
        ], [], [
            'email' => __('moonshine-newsletter::newsletter.fields.email'),
            'privacy' => __('moonshine-newsletter::newsletter.fields.privacy_short'),
        ]);

        $download = Downloads::find($data['download'] ?? null);
        $message = __('moonshine-newsletter::newsletter.'.($download !== null ? 'pending_download' : 'pending'));

        // Bots bekommen dieselbe Antwort, es passiert aber nichts (keine Bestätigungsmail an fremde Adressen).
        $blocked = $guard->check($request);

        if ($blocked !== null) {
            Log::info('Newsletter-Anmeldung verworfen', ['grund' => $blocked]);
        } else {
            $subscriber = $subscriptions->subscribe(
                email: $data['email'],
                consentText: self::consentText(),
                name: filled($data['name'] ?? null) ? trim((string) $data['name']) : null,
                source: $download !== null ? Downloads::source($download['key']) : 'form',
                ip: $request->ip(),
                userId: is_numeric($id = $request->user()?->getAuthIdentifier()) ? (int) $id : null,
            );

            // Bereits bestätigt: keine erneute Einwilligung nötig, Link direkt verschicken.
            // Die Antwort bleibt gleich, damit niemand erkennen kann, ob eine Adresse angemeldet ist.
            if ($download !== null && $subscriber->isSubscribed()) {
                Downloads::send($subscriber, $download);
            }
        }

        $redirect = back()->with('newsletter_status', $message);

        // Zurück zum Formular, wenn die Seite einen Anker mitschickt.
        $anchor = (string) $request->input('anchor');

        return preg_match('/^[a-z][a-z0-9-]{0,40}$/', $anchor) === 1
            ? redirect()->to(strtok(url()->previous(), '#').'#'.$anchor)->with('newsletter_status', $message)
            : $redirect;
    }

    public function confirmShow(string $token): View
    {
        return $this->page('moonshine-newsletter::confirm', ['subscriber' => $this->subscriber($token)]);
    }

    public function confirm(Request $request, Subscriptions $subscriptions, string $token): View
    {
        $subscriber = $this->subscriber($token);
        $wasPending = ! $subscriber->isSubscribed();
        $confirmed = $subscriptions->confirm($subscriber, $request->ip());
        $download = $confirmed ? Downloads::of($subscriber) : null;

        // Mail nur beim ersten Bestätigen; der Link steht zusätzlich auf der Seite.
        if ($download !== null && $wasPending) {
            Downloads::send($subscriber, $download);
        }

        return $this->page('moonshine-newsletter::result', [
            'message' => __('moonshine-newsletter::newsletter.'.($confirmed ? 'confirmed' : 'expired')),
            'success' => $confirmed,
            'download' => $download,
        ]);
    }

    public function unsubscribeShow(string $token): View
    {
        return $this->page('moonshine-newsletter::unsubscribe', ['subscriber' => $this->subscriber($token)]);
    }

    /**
     * Abmeldung per Formular oder One-Click aus dem Mailprogramm (RFC 8058, ohne CSRF-Token).
     */
    public function unsubscribe(Request $request, Subscriptions $subscriptions, string $token): View|Response
    {
        $subscriptions->unsubscribe($this->subscriber($token));

        if ($request->input('List-Unsubscribe') === 'One-Click') {
            return response('', 200);
        }

        return $this->page('moonshine-newsletter::result', [
            'message' => __('moonshine-newsletter::newsletter.unsubscribed'),
            'success' => true,
        ]);
    }

    /**
     * Wortlaut der Einwilligung (wird als Nachweis gespeichert).
     */
    public static function consentText(): string
    {
        return (string) __('moonshine-newsletter::newsletter.consent', ['site' => config('app.name')]);
    }

    public static function layout(): string
    {
        $layout = config('moonshine-newsletter.layout') ?? config('moonshine-shop.layout');

        return is_string($layout) && $layout !== '' ? $layout : 'moonshine-newsletter::layout';
    }

    private function subscriber(string $token): Subscriber
    {
        return Subscriber::query()->where('token', $token)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $view, array $data = []): View
    {
        return view($view, [...$data, 'layout' => self::layout()]);
    }
}
