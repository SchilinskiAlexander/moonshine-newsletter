<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use SchilinskiAlexander\MoonShineNewsletter\Contracts\NewsletterEmailCheck;
use SchilinskiAlexander\MoonShineNewsletter\Enums\CampaignStatus;
use SchilinskiAlexander\MoonShineNewsletter\Enums\SubscriberStatus;
use SchilinskiAlexander\MoonShineNewsletter\Jobs\SendCampaign;
use SchilinskiAlexander\MoonShineNewsletter\Jobs\SendCampaignBatch;
use SchilinskiAlexander\MoonShineNewsletter\Mail\CampaignMail;
use SchilinskiAlexander\MoonShineNewsletter\Mail\ConfirmSubscriptionMail;
use SchilinskiAlexander\MoonShineNewsletter\Mail\DownloadMail;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;
use SchilinskiAlexander\MoonShineNewsletter\Models\NewsletterList;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;
use SchilinskiAlexander\MoonShineNewsletter\Support\SpamGuard;
use SchilinskiAlexander\MoonShineShop\Cart\CartSummary;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutConsentProvider;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Models\Order;

beforeEach(function (): void {
    Mail::fake();
});

function subscribed(string $email = 'info@radio-sonne.test', ?NewsletterList $list = null): Subscriber
{
    $subscriber = Subscriber::query()->create([
        'email' => $email,
        'status' => SubscriberStatus::Subscribed,
        'requested_at' => now()->subDay(),
        'confirmed_at' => now(),
    ]);
    $subscriber->lists()->attach(($list ?? NewsletterList::query()->firstOrCreate(['name' => 'Newsletter'], ['is_default' => true]))->id);

    return $subscriber;
}

it('startet die Anmeldung mit Double-Opt-in und speichert den Nachweis', function (): void {
    $this->post(route('newsletter.store'), ['email' => 'Info@Radio-Sonne.test', 'privacy' => '1', ...guardFields(), 'website' => ''])
        ->assertRedirect()
        ->assertSessionHas('newsletter_status');

    $subscriber = Subscriber::query()->sole();

    expect($subscriber->email)->toBe('info@radio-sonne.test')
        ->and($subscriber->status)->toBe(SubscriberStatus::Pending)
        ->and($subscriber->consent_text)->toContain('Newsletter')
        ->and($subscriber->request_ip)->toBe('127.0.0.0')
        ->and($subscriber->requested_at)->not->toBeNull()
        ->and($subscriber->lists()->pluck('name')->all())->toBe(['Newsletter']);

    Mail::assertQueued(ConfirmSubscriptionMail::class, static fn (ConfirmSubscriptionMail $mail): bool => $mail->hasTo('info@radio-sonne.test'));
});

it('verlangt die Einwilligung und ignoriert Bots im Honeypot', function (): void {
    $this->post(route('newsletter.store'), ['email' => 'a@b.test'])->assertSessionHasErrors('privacy');
    $this->post(route('newsletter.store'), ['email' => 'bot@b.test', 'privacy' => '1', ...guardFields(), 'website' => 'spam'])->assertSessionHas('newsletter_status');

    expect(Subscriber::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('bestätigt erst per Button (POST), nicht beim Öffnen des Links', function (): void {
    $this->post(route('newsletter.store'), ['email' => 'info@radio-sonne.test', 'privacy' => '1', ...guardFields()]);
    $subscriber = Subscriber::query()->sole();

    $this->get($subscriber->confirmUrl())->assertOk()->assertSee('Anmeldung bestätigen');
    expect($subscriber->fresh()?->status)->toBe(SubscriberStatus::Pending);

    $this->post(route('newsletter.confirm.store', ['token' => $subscriber->token]))
        ->assertOk()
        ->assertSee('Deine Anmeldung zum Newsletter ist bestätigt.');

    $fresh = $subscriber->fresh();
    expect($fresh?->status)->toBe(SubscriberStatus::Subscribed)
        ->and($fresh?->confirmed_at)->not->toBeNull()
        ->and($fresh?->confirm_ip)->toBe('127.0.0.0');
});

it('lehnt abgelaufene Bestätigungen ab', function (): void {
    $this->post(route('newsletter.store'), ['email' => 'info@radio-sonne.test', 'privacy' => '1', ...guardFields()]);
    $subscriber = Subscriber::query()->sole();

    $this->travel(8)->days();

    $this->post(route('newsletter.confirm.store', ['token' => $subscriber->token]))->assertSee('abgelaufen');
    expect($subscriber->fresh()?->status)->toBe(SubscriberStatus::Pending);
});

it('verschickt bestätigten Abonnenten keine neue Bestätigung', function (): void {
    subscribed();

    $this->post(route('newsletter.store'), ['email' => 'info@radio-sonne.test', 'privacy' => '1', ...guardFields()])->assertSessionHas('newsletter_status');

    Mail::assertNothingQueued();
    expect(Subscriber::query()->sole()->status)->toBe(SubscriberStatus::Subscribed);
});

it('meldet per Formular und per One-Click ab', function (): void {
    $a = subscribed('a@radio.test');
    $b = subscribed('b@radio.test');

    $this->get($a->unsubscribeUrl())->assertOk()->assertSee('a@radio.test');
    $this->post(route('newsletter.unsubscribe.store', ['token' => $a->token]))->assertOk()->assertSee('abgemeldet');

    // Mailprogramm: POST ohne CSRF-Token mit List-Unsubscribe=One-Click.
    $this->call('POST', route('newsletter.unsubscribe.store', ['token' => $b->token]), ['List-Unsubscribe' => 'One-Click'])->assertOk();

    expect($a->fresh()?->status)->toBe(SubscriberStatus::Unsubscribed)
        ->and($b->fresh()?->status)->toBe(SubscriberStatus::Unsubscribed)
        ->and($b->fresh()?->unsubscribed_at)->not->toBeNull();
});

it('liefert 404 für unbekannte Tokens', function (): void {
    $this->get(route('newsletter.confirm', ['token' => str_repeat('a', 40)]))->assertNotFound();
});

it('ergänzt das freiwillige Newsletter-Häkchen in der Kasse und meldet nach der Bestellung an', function (): void {
    $consents = app(CheckoutConsentProvider::class)->consentsFor(new CartSummary);

    $newsletter = collect($consents)->firstWhere('key', 'newsletter');
    expect($newsletter)->not->toBeNull()
        ->and($newsletter->required)->toBeFalse()
        ->and(count($consents))->toBeGreaterThan(1);

    $order = Order::factory()->create([
        'email' => 'kunde@radio.test',
        'consents' => [['key' => 'newsletter', 'text' => $newsletter->text(), 'accepted_at' => now()->toIso8601String()]],
    ]);
    event(new OrderPlaced($order));

    $subscriber = Subscriber::query()->sole();
    expect($subscriber->email)->toBe('kunde@radio.test')
        ->and($subscriber->source)->toBe('checkout')
        ->and($subscriber->status)->toBe(SubscriberStatus::Pending);
    Mail::assertQueued(ConfirmSubscriptionMail::class);
});

it('meldet ohne Häkchen in der Kasse nicht an', function (): void {
    event(new OrderPlaced(Order::factory()->create(['consents' => [['key' => 'terms', 'text' => 'AGB', 'accepted_at' => now()->toIso8601String()]]])));

    expect(Subscriber::query()->count())->toBe(0);
});

it('versendet eine Kampagne in Paketen nur an bestätigte Abonnenten der Listen', function (): void {
    config(['moonshine-newsletter.batch_size' => 2]);
    $list = NewsletterList::query()->create(['name' => 'Kunden']);
    $other = NewsletterList::query()->create(['name' => 'Andere']);

    foreach (['a', 'b', 'c'] as $name) {
        subscribed("{$name}@radio.test", $list);
    }
    subscribed('fremd@radio.test', $other);
    $pending = Subscriber::query()->create(['email' => 'offen@radio.test', 'status' => SubscriberStatus::Pending]);
    $pending->lists()->attach($list->id);

    $campaign = Campaign::query()->create(['subject' => 'Neue Winter-Designs', 'content' => "## Hallo\n\nNeue **Designs**!"]);
    $campaign->lists()->attach($list->id);

    (new SendCampaign($campaign->id))->handle();

    $fresh = $campaign->fresh();
    expect($fresh?->status)->toBe(CampaignStatus::Sent)
        ->and($fresh?->recipients_count)->toBe(3)
        ->and($fresh?->sentCount())->toBe(3);

    Mail::assertSent(CampaignMail::class, 3);
    Mail::assertNotSent(CampaignMail::class, static fn (CampaignMail $mail): bool => $mail->hasTo('fremd@radio.test') || $mail->hasTo('offen@radio.test'));
});

it('sendet bei Wiederholung niemandem doppelt', function (): void {
    $list = NewsletterList::query()->create(['name' => 'Kunden']);
    subscribed('a@radio.test', $list);
    $campaign = Campaign::query()->create(['subject' => 'Test', 'content' => 'Hallo']);
    $campaign->lists()->attach($list->id);

    (new SendCampaign($campaign->id))->handle();
    $campaign->forceFill(['status' => CampaignStatus::Sending])->save();
    (new SendCampaign($campaign->id))->handle();

    Mail::assertSent(CampaignMail::class, 1);
});

it('verteilt Pakete mit Pause über die Queue', function (): void {
    Bus::fake([SendCampaignBatch::class]);
    config(['moonshine-newsletter.batch_size' => 2, 'moonshine-newsletter.batch_delay_seconds' => 60]);
    $list = NewsletterList::query()->create(['name' => 'Kunden']);
    foreach (range(1, 5) as $i) {
        subscribed("k{$i}@radio.test", $list);
    }
    $campaign = Campaign::query()->create(['subject' => 'Test', 'content' => 'Hallo']);
    $campaign->lists()->attach($list->id);

    (new SendCampaign($campaign->id))->handle();

    Bus::assertDispatchedTimes(SendCampaignBatch::class, 3);
});

it('überspringt Abonnenten, die sich während des Versands abgemeldet haben', function (): void {
    $list = NewsletterList::query()->create(['name' => 'Kunden']);
    $a = subscribed('a@radio.test', $list);
    $campaign = Campaign::query()->create(['subject' => 'Test', 'content' => 'Hallo', 'status' => CampaignStatus::Sending]);
    $campaign->lists()->attach($list->id);
    $send = $campaign->sends()->create(['newsletter_subscriber_id' => $a->id]);

    $a->forceFill(['status' => SubscriberStatus::Unsubscribed])->save();
    (new SendCampaignBatch($campaign->id, [$send->id]))->handle();

    Mail::assertNothingSent();
    expect($send->fresh()?->failed_at)->not->toBeNull()
        ->and($campaign->fresh()?->status)->toBe(CampaignStatus::Sent);
});

it('enthält Abmeldelink, One-Click-Header und Impressum in der Newsletter-Mail', function (): void {
    $subscriber = subscribed();
    $campaign = Campaign::query()->create(['subject' => 'Neu', 'preheader' => 'Winter', 'content' => 'Hallo **Welt**']);
    $mail = new CampaignMail($campaign, $subscriber);

    $mail->assertSeeInHtml('Welt</strong>', false);
    $mail->assertSeeInHtml($subscriber->unsubscribeUrl());
    expect($mail->headers()->text)->toBe([
        'List-Unsubscribe' => '<'.$subscriber->unsubscribeUrl().'>',
        'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
    ]);
});

it('startet geplante Kampagnen über den Befehl', function (): void {
    Bus::fake([SendCampaign::class]);
    $due = Campaign::query()->create(['subject' => 'Fällig', 'content' => 'x', 'status' => CampaignStatus::Scheduled, 'scheduled_at' => now()->subMinute()]);
    $later = Campaign::query()->create(['subject' => 'Später', 'content' => 'x', 'status' => CampaignStatus::Scheduled, 'scheduled_at' => now()->addHour()]);

    $this->artisan('newsletter:send-scheduled')->assertSuccessful();

    Bus::assertDispatched(SendCampaign::class, static fn (SendCampaign $job): bool => $job->campaignId === $due->id);
    Bus::assertNotDispatched(SendCampaign::class, static fn (SendCampaign $job): bool => $job->campaignId === $later->id);
    expect($due->fresh()?->status)->toBe(CampaignStatus::Sending);
});

it('löscht alte unbestätigte Anmeldungen beim Prunen', function (): void {
    Subscriber::query()->create(['email' => 'alt@radio.test', 'status' => SubscriberStatus::Pending, 'updated_at' => now()->subDays(40)]);
    subscribed();

    $this->artisan('model:prune', ['--model' => [Subscriber::class]])->assertSuccessful();

    expect(Subscriber::query()->pluck('email')->all())->toBe(['info@radio-sonne.test']);
});

it('verwirft Anmeldungen von Bots ohne Speichern und ohne Bestätigungsmail', function (array $override): void {
    $this->post(route('newsletter.store'), ['email' => 'opfer@example.test', 'privacy' => '1', ...guardFields(), ...$override])
        ->assertSessionHas('newsletter_status');

    expect(Subscriber::query()->count())->toBe(0);
    Mail::assertNothingQueued();
})->with([
    'ohne Zeitstempel' => [[SpamGuard::TIMESTAMP_FIELD => '']],
    'gefälschter Zeitstempel' => [[SpamGuard::TIMESTAMP_FIELD => (string) time()]],
    'ohne JavaScript' => [[SpamGuard::JS_FIELD => '']],
]);

it('verwirft abgelehnte Adressen und begrenzt die Anmeldungen je IP und Tag', function (): void {
    app()->bind(NewsletterEmailCheck::class, static fn (): NewsletterEmailCheck => new class implements NewsletterEmailCheck
    {
        public function reason(string $email): ?string
        {
            return str_ends_with($email, '@wegwerf.test') ? 'Wegwerf-Postfach' : null;
        }
    });
    config(['moonshine-newsletter.spam.per_ip_per_day' => 2]);

    $this->post(route('newsletter.store'), ['email' => 'bot@wegwerf.test', 'privacy' => '1', ...guardFields()]);

    foreach (['a@example.test', 'b@example.test', 'c@example.test'] as $email) {
        $this->post(route('newsletter.store'), ['email' => $email, 'privacy' => '1', ...guardFields()])->assertSessionHas('newsletter_status');
    }

    expect(Subscriber::query()->orderBy('email')->pluck('email')->all())->toBe(['a@example.test', 'b@example.test']);
});

it('zeigt das freiwillige Namensfeld und speichert den Namen', function (): void {
    $this->get(route('newsletter.show'))
        ->assertOk()
        ->assertSee('name="name"', false)
        ->assertSee('name="'.SpamGuard::JS_FIELD.'"', false);

    $this->post(route('newsletter.store'), ['email' => 'eva@example.test', 'name' => '  Eva Beispiel ', 'privacy' => '1', ...guardFields()]);
    $this->post(route('newsletter.store'), ['email' => 'ohne@example.test', 'name' => '', 'privacy' => '1', ...guardFields()]);

    expect(Subscriber::query()->where('email', 'eva@example.test')->value('name'))->toBe('Eva Beispiel')
        ->and(Subscriber::query()->where('email', 'ohne@example.test')->value('name'))->toBeNull();

    config(['moonshine-newsletter.name_field' => false]);

    $this->get(route('newsletter.show'))->assertDontSee('name="name"', false);
});

it('erkennt den Vornamen für die Anrede und lässt Altdaten ohne echten Namen aus', function (?string $name, string $email, ?int $acyId, ?string $expected): void {
    $subscriber = (new Subscriber)->forceFill(['name' => $name, 'email' => $email, 'acy_id' => $acyId]);

    expect($subscriber->firstName())->toBe($expected);
})->with([
    'Vorname' => ['Eva', 'eva@example.test', null, 'Eva'],
    'voller Name' => ['Sabrina Fechtner', 's@example.test', 7, 'Sabrina'],
    'klein geschrieben' => ['tim', 'radio@example.test', 7, 'Tim'],
    'Umlaut und Bindestrich' => ['Jörg-Peter', 'j@example.test', null, 'Jörg-Peter'],
    'Altdaten: nur Adressteil' => ['adrienne_ray', 'adrienne_ray@example.test', 7, null],
    'Altdaten: Adressteil ohne Unterstrich' => ['dancefm', 'dancefm@example.test', 7, null],
    'mit Ziffern' => ['radio24', 'info@example.test', null, null],
    'Sendername' => ['Nordlicht Sound Radio', 'info@nordlicht.test', 7, null],
    'Sendername mit Bindestrich' => ['Hitradio-Musterstadt', 'info@musterstadt.test', 7, null],
    'Nachname mit fm' => ['Patrick Hofmann', 'p@example.test', 7, 'Patrick'],
    'zusammengeschrieben' => ['MaikAlbers', 'm@example.test', 7, 'Maik'],
    'Großbuchstaben' => ['MARK', 'm@example.test', 7, 'Mark'],
    'Zufallszeichen' => ['CSiOWWKkYgDMXRKqPqZ', 'x@example.test', 7, null],
    'Zufallszeichen klein beginnend' => ['rBmlbiBEccTltlfOH', 'x@example.test', 7, null],
    'leer' => [null, 'x@example.test', null, null],
]);

it('spricht Abonnenten in Betreff und Inhalt mit Vornamen an', function (): void {
    $campaign = Campaign::query()->create(['subject' => '{vorname}, neue Designs', 'content' => "{anrede}\n\nNeue Designs sind da."]);

    $eva = subscribed('eva@example.test');
    $eva->forceFill(['name' => 'Eva'])->save();
    $mail = new CampaignMail($campaign, $eva);

    $mail->assertSeeInHtml('Hallo Eva,');
    expect($mail->envelope()->subject)->toBe('Eva, neue Designs');

    $nameless = subscribed('ohne@example.test');
    (new CampaignMail($campaign, $nameless))->assertSeeInHtml('Hallo,')->assertDontSeeInHtml('{anrede}');

    $evil = subscribed('evil@example.test');
    $evil->forceFill(['name' => '<script>'])->save();
    (new CampaignMail($campaign, $evil))->assertDontSeeInHtml('<script>', false);
});

it('hängt an Kampagne, Bestätigung und Download die Grußformel an', function (): void {
    config(['app.name' => 'Demo-Shop', 'moonshine-newsletter.from.name' => null]);
    $subscriber = subscribed('eva@example.test');
    $campaign = Campaign::query()->create(['subject' => 'Neu', 'content' => 'Neue Designs sind da.']);

    (new CampaignMail($campaign, $subscriber))->assertSeeInOrderInHtml(['Neue Designs sind da.', 'Viele Grüße', 'Demo-Shop', 'Newsletter abbestellen']);
    (new ConfirmSubscriptionMail($subscriber))->assertSeeInHtml('Viele Grüße');
    (new DownloadMail($subscriber, ['key' => 'x', 'title' => 'Theme 7', 'url' => 'https://free.example.test/t.zip']))->assertSeeInOrderInHtml(['Jetzt herunterladen', 'Viele Grüße']);

    config(['moonshine-newsletter.from.name' => 'Alexander von Demo-Shop']);
    (new CampaignMail($campaign, $subscriber))->assertSeeInHtml('Alexander von Demo-Shop');
});

it('macht aus {button: …} einen Knopf und lässt HTML im Inhalt stehen', function (): void {
    $campaign = Campaign::query()->create(['subject' => 'Tipps & Tricks', 'content' => "Hallo\n\n{button: Zum Shop | https://demo-shop.test/}\n\n<a href=\"https://demo-shop.test/x\" class=\"button button-primary\">Mehr</a>"]);
    $mail = new CampaignMail($campaign, subscribed());

    $mail->assertSeeInHtml('class="action"', false)
        ->assertSeeInHtml('>Zum Shop</a>', false)
        ->assertSeeInHtml('>Mehr</a>', false)
        ->assertDontSeeInHtml('&lt;a', false)
        ->assertDontSeeInHtml('{button', false);

    // Nur Links mit http(s) werden zum Knopf.
    expect(Campaign::buttons('{button: Böse | javascript:alert(1)}'))->toBe('{button: Böse | javascript:alert(1)}');
});

it('erkennt Knöpfe auch mit Windows-Zeilenenden aus dem Formular und direkt nach einer Liste', function (): void {
    $html = (new Campaign(['content' => "Das ist dabei:\r\n\r\n- Designs\r\n- Angebote\r\n{button: Zum Shop | https://demo-shop.test/}\r\n\r\nViel Spaß!"]))->contentHtml();

    expect($html)->toContain('class="button button-primary"')
        ->toContain('>Zum Shop</a>')
        ->not->toContain('{button')
        ->toContain('<li>Angebote</li>');
});
