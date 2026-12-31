<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;
use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignSend;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;
use SchilinskiAlexander\MoonShineNewsletter\Support\Tracking;

/**
 * Newsletter an einen Abonnenten, mit persönlichem Abmeldelink und
 * One-Click-Abmeldung (RFC 8058) für Mailprogramme.
 */
final class CampaignMail extends Mailable
{
    public function __construct(
        public Campaign $campaign,
        public ?Subscriber $subscriber,
        public ?CampaignSend $send = null,
    ) {
        if ($subscriber?->locale !== null) {
            $this->locale($subscriber->locale);
        }
    }

    public function envelope(): Envelope
    {
        $address = config('moonshine-newsletter.from.address');
        $name = config('moonshine-newsletter.from.name');

        return new Envelope(
            from: is_string($address) && $address !== ''
                ? new Address($address, is_string($name) && $name !== '' ? $name : null)
                : null,
            subject: $this->personalize($this->campaign->subject, html: false),
        );
    }

    /**
     * Platzhalter für die persönliche Anrede ersetzen:
     * {anrede} → „Hallo Eva,“ bzw. „Hallo,“ ohne Vornamen; {vorname} → „Eva“ bzw. leer.
     */
    public function personalize(string $text, bool $html = true): string
    {
        $firstName = $this->subscriber?->firstName();
        $escape = static fn (string $value): string => $html ? e($value) : $value;

        return strtr($text, [
            '{anrede}' => $escape((string) __('moonshine-newsletter::newsletter.campaign_mail.greeting'.($firstName !== null ? '_name' : ''), ['name' => (string) $firstName])),
            '{vorname}' => $escape((string) $firstName),
        ]);
    }

    public function headers(): Headers
    {
        if ($this->subscriber === null) {
            return new Headers;
        }

        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'moonshine-newsletter::mail.campaign',
            with: [
                'campaign' => $this->campaign,
                'contentHtml' => $this->contentHtml(),
                'unsubscribeUrl' => $this->subscriber?->unsubscribeUrl(),
            ],
        );
    }

    /**
     * Inhalt mit persönlicher Anrede; beim echten Versand mit Klick-Links und Öffnungs-Bild.
     */
    public function contentHtml(): string
    {
        $html = $this->personalize($this->campaign->contentHtml());

        return $this->send !== null && Tracking::enabled() ? Tracking::apply($html, $this->send) : $html;
    }
}
