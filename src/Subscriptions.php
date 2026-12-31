<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineNewsletter\Enums\SubscriberStatus;
use SchilinskiAlexander\MoonShineNewsletter\Mail\ConfirmSubscriptionMail;
use SchilinskiAlexander\MoonShineNewsletter\Models\NewsletterList;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;

/**
 * Anmelden (Double-Opt-in), Bestätigen und Abmelden.
 */
final class Subscriptions
{
    /**
     * Startet eine Anmeldung und verschickt die Bestätigungsmail.
     * Bereits bestätigte Adressen bleiben unverändert (keine Mail, kein Hinweis nach außen).
     *
     * @param  list<int>|null  $listIds  null = Standardlisten
     */
    public function subscribe(
        string $email,
        string $consentText,
        ?string $name = null,
        string $source = 'form',
        ?string $ip = null,
        ?int $userId = null,
        ?array $listIds = null,
    ): Subscriber {
        $email = mb_strtolower(trim($email));
        $subscriber = Subscriber::query()->firstOrNew(['email' => $email]);

        if ($subscriber->exists && $subscriber->isSubscribed()) {
            $subscriber->lists()->syncWithoutDetaching($listIds ?? NewsletterList::defaultIds());

            return $subscriber;
        }

        $subscriber->fill([
            'name' => filled($name) ? trim((string) $name) : $subscriber->name,
            'status' => SubscriberStatus::Pending,
            'locale' => app()->getLocale(),
            'user_id' => $userId ?? $subscriber->user_id,
            'source' => $source,
            'consent_text' => $consentText,
            'requested_at' => now(),
            'request_ip' => Subscriber::anonymizeIp($ip),
            'unsubscribed_at' => null,
        ]);

        // Neues Token, damit alte Bestätigungs-/Abmeldelinks nicht mehr gelten.
        $subscriber->token = Str::random(40);
        $subscriber->save();
        $subscriber->lists()->syncWithoutDetaching($listIds ?? NewsletterList::defaultIds());

        Mail::to($subscriber->email)->queue(new ConfirmSubscriptionMail($subscriber));

        return $subscriber;
    }

    /**
     * @return bool true, wenn die Anmeldung (jetzt oder früher) bestätigt ist
     */
    public function confirm(Subscriber $subscriber, ?string $ip = null): bool
    {
        if ($subscriber->isSubscribed()) {
            return true;
        }

        if ($subscriber->status !== SubscriberStatus::Pending || $subscriber->confirmationExpired()) {
            return false;
        }

        $subscriber->forceFill([
            'status' => SubscriberStatus::Subscribed,
            'confirmed_at' => now(),
            'confirm_ip' => Subscriber::anonymizeIp($ip),
        ])->save();

        return true;
    }

    public function unsubscribe(Subscriber $subscriber): void
    {
        if ($subscriber->status === SubscriberStatus::Unsubscribed) {
            return;
        }

        $subscriber->forceFill([
            'status' => SubscriberStatus::Unsubscribed,
            'unsubscribed_at' => now(),
        ])->save();
    }
}
