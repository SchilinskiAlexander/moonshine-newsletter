<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use SchilinskiAlexander\MoonShineNewsletter\Enums\SubscriberStatus;
use SchilinskiAlexander\MoonShineNewsletter\Mail\ConfirmSubscriptionMail;
use SchilinskiAlexander\MoonShineNewsletter\Mail\DownloadMail;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;

beforeEach(function (): void {
    Mail::fake();
    config(['moonshine-newsletter.downloads' => [
        'theme-7' => ['title' => 'Theme_7 für Demo_Player', 'url' => 'https://free.example.test/theme_7.zip'],
    ]]);
});

it('verschickt den Download erst nach der Bestätigung und zeigt ihn auf der Bestätigungsseite', function (): void {
    $this->post(route('newsletter.store'), ['email' => 'radio@example.test', 'privacy' => '1', ...guardFields(), 'download' => 'theme-7', 'anchor' => 'download'])
        ->assertRedirectContains('#download')
        ->assertSessionHas('newsletter_status', __('moonshine-newsletter::newsletter.pending_download'));

    $subscriber = Subscriber::query()->sole();

    expect($subscriber->source)->toBe('download:theme-7');
    Mail::assertQueued(ConfirmSubscriptionMail::class);
    Mail::assertNotQueued(DownloadMail::class);

    $this->post(route('newsletter.confirm.store', $subscriber->token))
        ->assertOk()
        ->assertSee('https://free.example.test/theme_7.zip');

    Mail::assertQueued(DownloadMail::class, static fn (DownloadMail $mail): bool => $mail->hasTo('radio@example.test')
        && $mail->download['url'] === 'https://free.example.test/theme_7.zip');

    // Erneutes Öffnen des Bestätigungslinks verschickt keine zweite Mail.
    $this->post(route('newsletter.confirm.store', $subscriber->token))->assertOk();
    Mail::assertQueued(DownloadMail::class, 1);
});

it('schickt bestätigten Abonnenten den Download sofort, ohne neue Bestätigung', function (): void {
    Subscriber::query()->create([
        'email' => 'stamm@example.test',
        'status' => SubscriberStatus::Subscribed,
        'requested_at' => now()->subYear(),
        'confirmed_at' => now()->subYear(),
    ]);

    $this->post(route('newsletter.store'), ['email' => 'stamm@example.test', 'privacy' => '1', ...guardFields(), 'download' => 'theme-7'])
        ->assertSessionHas('newsletter_status', __('moonshine-newsletter::newsletter.pending_download'));

    Mail::assertNotQueued(ConfirmSubscriptionMail::class);
    Mail::assertQueued(DownloadMail::class, 1);
});

it('lehnt unbekannte Downloads und fremde Anker ab', function (): void {
    $this->post(route('newsletter.store'), ['email' => 'x@example.test', 'privacy' => '1', ...guardFields(), 'download' => 'gibts-nicht'])
        ->assertSessionHasErrors('download');

    $this->from('/seite')->post(route('newsletter.store'), ['email' => 'y@example.test', 'privacy' => '1', ...guardFields(), 'anchor' => 'javascript:alert(1)'])
        ->assertRedirect('/seite');
});

it('rendert die Download-Mail mit Link und Abmeldelink', function (): void {
    $subscriber = Subscriber::query()->create(['email' => 'mail@example.test', 'status' => SubscriberStatus::Subscribed]);
    $mail = new DownloadMail($subscriber, ['key' => 'theme-7', 'title' => 'Theme_7 für Demo_Player', 'url' => 'https://free.example.test/theme_7.zip']);

    $mail->assertHasSubject('Dein Download: Theme_7 für Demo_Player');
    $mail->assertSeeInHtml('https://free.example.test/theme_7.zip');
    $mail->assertSeeInHtml($subscriber->unsubscribeUrl());
});

it('spricht in Bestätigungs- und Download-Mail mit Vornamen an', function (): void {
    $subscriber = Subscriber::query()->create(['email' => 'eva@example.test', 'name' => 'eva']);

    (new ConfirmSubscriptionMail($subscriber))->assertSeeInHtml('Hallo Eva,');
    (new DownloadMail($subscriber, ['key' => 'theme-7', 'title' => 'Theme 7', 'url' => 'https://free.example.test/t.zip']))->assertSeeInHtml('Hallo Eva,');

    $nameless = Subscriber::query()->create(['email' => 'ohne@example.test']);
    (new ConfirmSubscriptionMail($nameless))->assertSeeInHtml('Hallo,');
});
