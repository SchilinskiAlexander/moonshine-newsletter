<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Shop;

use SchilinskiAlexander\MoonShineNewsletter\Subscriptions;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;

/**
 * Startet die Newsletter-Anmeldung (Double-Opt-in), wenn das Häkchen in der Kasse gesetzt war.
 */
final readonly class SubscribeFromCheckout
{
    public function __construct(private Subscriptions $subscriptions) {}

    public function handle(OrderPlaced $event): void
    {
        $order = $event->order;

        foreach ($order->consents ?? [] as $consent) {
            if ($consent['key'] !== NewsletterCheckoutConsents::KEY) {
                continue;
            }

            $this->subscriptions->subscribe(
                email: $order->email,
                consentText: (string) $consent['text'],
                name: $order->customerName(),
                source: 'checkout',
                ip: request()->ip(),
                userId: $order->user_id,
            );

            return;
        }
    }
}
