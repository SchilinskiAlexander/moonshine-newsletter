<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;

/**
 * Download-Link als Dankeschön für die bestätigte Anmeldung.
 */
final class DownloadMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array{key: string, title: string, url: string}  $download
     */
    public function __construct(public Subscriber $subscriber, public array $download)
    {
        $this->locale($subscriber->locale ?? app()->getLocale());
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('moonshine-newsletter::newsletter.download_mail.subject', ['title' => $this->download['title']]));
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'moonshine-newsletter::mail.download',
            with: [
                'title' => $this->download['title'],
                'url' => $this->download['url'],
                'unsubscribeUrl' => $this->subscriber->unsubscribeUrl(),
            ],
        );
    }
}
