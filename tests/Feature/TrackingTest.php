<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use SchilinskiAlexander\MoonShineNewsletter\Enums\SubscriberStatus;
use SchilinskiAlexander\MoonShineNewsletter\Mail\CampaignMail;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;
use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignConversion;
use SchilinskiAlexander\MoonShineNewsletter\Models\CampaignSend;
use SchilinskiAlexander\MoonShineNewsletter\Models\NewsletterList;
use SchilinskiAlexander\MoonShineNewsletter\Models\Subscriber;
use SchilinskiAlexander\MoonShineNewsletter\Support\CampaignStats;
use SchilinskiAlexander\MoonShineNewsletter\Support\Tracking;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Models\Order;

beforeEach(function (): void {
    Mail::fake();
});

function trackedSend(string $email = 'eva@radio.test'): CampaignSend
{
    $list = NewsletterList::query()->firstOrCreate(['name' => 'Newsletter'], ['is_default' => true]);
    $subscriber = Subscriber::query()->create([
        'email' => $email,
        'status' => SubscriberStatus::Subscribed,
        'requested_at' => now()->subDay(),
        'confirmed_at' => now(),
    ]);
    $subscriber->lists()->attach($list->id);

    $campaign = Campaign::query()->firstOrCreate(['subject' => 'Black Friday'], [
        'content' => "Hallo\n\n{button: Zum Shop | https://demo-shop.test/}\n\n[Designs](https://demo-shop.test/produkt-kategorie/cms-classic)",
        'started_at' => now()->subHour(),
    ]);

    return CampaignSend::query()->create([
        'newsletter_campaign_id' => $campaign->id,
        'newsletter_subscriber_id' => $subscriber->id,
        'sent_at' => now()->subHour(),
    ]);
}

function clickUrl(CampaignSend $send, string $url = 'https://demo-shop.test/'): string
{
    return Tracking::clickUrl($send->trackingToken(), $url);
}

it('schreibt beim echten Versand Links um und hängt das Öffnungs-Bild an, Testmails nicht', function (): void {
    $send = trackedSend();
    $campaign = $send->campaign;

    $html = (new CampaignMail($campaign, $send->subscriber, $send))->contentHtml();

    expect($html)->toContain(route('newsletter.click', ['token' => $send->fresh()->token]))
        ->toContain(route('newsletter.open', ['token' => $send->fresh()->token]))
        ->not->toContain('href="https://demo-shop.test/"');

    $test = (new CampaignMail($campaign, null))->contentHtml();

    expect($test)->toContain('href="https://demo-shop.test/"')
        ->not->toContain('/newsletter/o/');
});

it('zählt Öffnungen über das Bild', function (): void {
    $send = trackedSend();
    $token = $send->trackingToken();

    $this->get(route('newsletter.open', ['token' => $token]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/gif');
    $this->get(route('newsletter.open', ['token' => $token]));

    expect($send->fresh()->opened_at)->not->toBeNull()
        ->and($send->fresh()->open_count)->toBe(2);
});

it('zählt Klicks, leitet weiter und setzt das Cookie für die Kaufzuordnung', function (): void {
    $send = trackedSend();

    $this->get(clickUrl($send, 'https://demo-shop.test/produkt-kategorie/cms-classic'))
        ->assertRedirect('https://demo-shop.test/produkt-kategorie/cms-classic')
        ->assertCookie(Tracking::COOKIE, (string) $send->id);

    $fresh = $send->fresh();
    expect($fresh->click_count)->toBe(1)
        ->and($fresh->clicked_at)->not->toBeNull()
        ->and($fresh->opened_at)->not->toBeNull()
        ->and($fresh->clicks()->sole()->url)->toBe('https://demo-shop.test/produkt-kategorie/cms-classic');
});

it('leitet bei falscher Signatur nur auf die Startseite und zählt nichts', function (): void {
    $send = trackedSend();

    $this->get(route('newsletter.click', ['token' => $send->trackingToken(), 'u' => 'https://boese.test/', 's' => 'falsch']))
        ->assertRedirect('/');

    expect($send->fresh()->click_count)->toBe(0);
});

it('rechnet eine Bestellung bis 3 Tage nach dem Klick dem Newsletter zu, danach nicht', function (): void {
    $send = trackedSend('kunde@radio.test');
    $send->forceFill(['clicked_at' => now()->subDays(2), 'click_count' => 1])->save();

    event(new OrderPlaced(Order::factory()->create(['email' => 'Kunde@Radio.test', 'total' => 2610, 'paid_at' => now()])));

    expect(CampaignConversion::query()->sole()->total)->toBe(2610);

    $late = trackedSend('spaet@radio.test');
    $late->forceFill(['clicked_at' => now()->subDays(4), 'click_count' => 1])->save();

    event(new OrderPlaced(Order::factory()->create(['email' => 'spaet@radio.test'])));

    expect(CampaignConversion::query()->count())->toBe(1);
});

it('rechnet über das Cookie zu, auch mit anderer E-Mail-Adresse', function (): void {
    $send = trackedSend();
    $send->forceFill(['clicked_at' => now(), 'click_count' => 1])->save();

    request()->cookies->set(Tracking::COOKIE, (string) $send->id);

    event(new OrderPlaced(Order::factory()->create(['email' => 'ganz-anders@firma.test'])));

    expect(CampaignConversion::query()->sole()->newsletter_send_id)->toBe($send->id);
});

it('fasst Zustellung, Öffnungen, Klicks, Links und bezahlten Umsatz zusammen', function (): void {
    $a = trackedSend('a@radio.test');
    $b = trackedSend('b@radio.test');
    trackedSend('c@radio.test');

    $this->get(route('newsletter.open', ['token' => $a->trackingToken()]));
    $this->get(clickUrl($b));
    $this->get(clickUrl($b));

    $paid = Order::factory()->create(['email' => 'b@radio.test', 'total' => 2610, 'paid_at' => now()]);
    event(new OrderPlaced($paid));

    $stats = new CampaignStats($a->campaign);

    expect($stats->sent())->toBe(3)
        ->and($stats->opened())->toBe(2)
        ->and($stats->clicked())->toBe(1)
        ->and($stats->clicks())->toBe(2)
        ->and($stats->openRate())->toBe(66.7)
        ->and($stats->orders())->toBe(1)
        ->and($stats->revenue())->toBe(2610)
        ->and($stats->links())->toBe([['url' => 'https://demo-shop.test/', 'clicks' => 2, 'people' => 1]])
        ->and($stats->recipients()[0]['email'])->toBe('b@radio.test')
        ->and($stats->recipients()[0]['revenue'])->toBe(2610);

    // Unbezahlte Bestellungen zählen als Bestellung, aber nicht zum Umsatz.
    $paid->forceFill(['paid_at' => null])->save();

    expect((new CampaignStats($a->campaign))->revenue())->toBe(0);
});

it('löscht Statistikdaten nach 24 Monaten', function (): void {
    $old = trackedSend('alt@radio.test');
    $old->forceFill(['sent_at' => now()->subMonths(25), 'opened_at' => now()->subMonths(25), 'open_count' => 3])->save();
    $old->clicks()->create(['url' => 'https://demo-shop.test/', 'created_at' => now()->subMonths(25)]);
    $new = trackedSend('neu@radio.test');
    $new->forceFill(['opened_at' => now(), 'open_count' => 1])->save();

    $this->artisan('newsletter:prune-tracking')->assertSuccessful();

    expect($old->fresh()->opened_at)->toBeNull()
        ->and($old->fresh()->token)->toBeNull()
        ->and($old->clicks()->count())->toBe(0)
        ->and($new->fresh()->open_count)->toBe(1);
});
