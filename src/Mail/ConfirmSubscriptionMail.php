<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;

/**
 * Double-Opt-in: Bitte um Bestätigung der Anmeldung.
 */
final class ConfirmSubscriptionMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Subscriber $subscriber)
    {
        $this->locale($subscriber->locale ?? app()->getLocale());
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('moonshine-newsletter::newsletter.confirm_mail.subject', ['site' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'moonshine-newsletter::mail.confirm',
            with: [
                'subscriber' => $this->subscriber,
                'url' => $this->subscriber->confirmUrl(),
                'days' => (int) config('moonshine-newsletter.confirm_valid_days', 7),
            ],
        );
    }
}
