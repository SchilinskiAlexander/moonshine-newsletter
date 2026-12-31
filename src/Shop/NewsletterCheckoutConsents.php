<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Shop;

use SchilinskiAlexander\MoonShineShop\Cart\CartSummary;
use SchilinskiAlexander\MoonShineShop\Checkout\Consent;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutConsentProvider;

/**
 * Ergänzt die vorhandenen Checkout-Einwilligungen (z. B. aus moonshine-legal-de)
 * um ein freiwilliges Häkchen für den Newsletter.
 */
final readonly class NewsletterCheckoutConsents implements CheckoutConsentProvider
{
    public const string KEY = 'newsletter';

    public function __construct(private CheckoutConsentProvider $inner) {}

    public function consentsFor(CartSummary $summary): array
    {
        return [
            ...$this->inner->consentsFor($summary),
            new Consent(self::KEY, e(__('moonshine-newsletter::newsletter.checkout_consent')), required: false),
        ];
    }
}
