<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineNewsletter\Console\PruneTracking;
use SchilinskiAlexander\MoonShineNewsletter\Console\SendScheduledCampaigns;
use SchilinskiAlexander\MoonShineNewsletter\Contracts\NewsletterEmailCheck;
use SchilinskiAlexander\MoonShineNewsletter\MoonShine\CampaignResource;
use SchilinskiAlexander\MoonShineNewsletter\MoonShine\NewsletterListResource;
use SchilinskiAlexander\MoonShineNewsletter\MoonShine\SubscriberResource;
use SchilinskiAlexander\MoonShineNewsletter\Shop\NewsletterCheckoutConsents;
use SchilinskiAlexander\MoonShineNewsletter\Shop\SubscribeFromCheckout;
use SchilinskiAlexander\MoonShineNewsletter\Shop\TrackNewsletterOrder;
use SchilinskiAlexander\MoonShineNewsletter\Subscriptions;
use SchilinskiAlexander\MoonShineNewsletter\Support\NullNewsletterEmailCheck;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutConsentProvider;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;

final class NewsletterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-newsletter.php', 'moonshine-newsletter');

        $this->app->singleton(Subscriptions::class);

        // Ohne eigene Prüfung der Anwendung: alle Adressen erlaubt.
        $this->app->bindIf(NewsletterEmailCheck::class, NullNewsletterEmailCheck::class);

        // Häkchen in der Kasse: vorhandene Einwilligungen (Shop/legal-de) ergänzen.
        if (interface_exists(CheckoutConsentProvider::class) && config('moonshine-newsletter.checkout_opt_in', true)) {
            $this->app->extend(
                CheckoutConsentProvider::class,
                static fn (CheckoutConsentProvider $provider): CheckoutConsentProvider => new NewsletterCheckoutConsents($provider),
            );
        }
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-newsletter');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-newsletter');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');

        if (class_exists(OrderPlaced::class)) {
            Event::listen(OrderPlaced::class, SubscribeFromCheckout::class);
            Event::listen(OrderPlaced::class, TrackNewsletterOrder::class);
        }

        // Bestätigen/Abmelden nicht indexieren (falls moonshine-seo installiert ist).
        // array_unique: Bei gecachter Config (config:cache) stehen die Einträge schon drin.
        config(['moonshine-seo.noindex_routes' => array_values(array_unique([
            ...(array) config('moonshine-seo.noindex_routes', []),
            'newsletter.confirm*',
            'newsletter.unsubscribe*',
            'newsletter.open',
            'newsletter.click',
        ]))]);

        if ($this->app->runningInConsole()) {
            $this->commands([SendScheduledCampaigns::class, PruneTracking::class]);

            $this->publishes([
                __DIR__.'/../../config/moonshine-newsletter.php' => config_path('moonshine-newsletter.php'),
            ], 'moonshine-newsletter-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-newsletter'),
            ], 'moonshine-newsletter-lang');

            $this->publishes([
                __DIR__.'/../../resources/views' => resource_path('views/vendor/moonshine-newsletter'),
            ], 'moonshine-newsletter-views');
        }

        // Geplante Kampagnen minütlich prüfen (Scheduler: schedule:run per Cron).
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command('newsletter:send-scheduled')->everyMinute()->withoutOverlapping();
            // Statistikdaten nach Ablauf der Frist löschen.
            $schedule->command('newsletter:prune-tracking')->dailyAt('03:30')->withoutOverlapping();
        });

        $core->resources([
            CampaignResource::class,
            SubscriberResource::class,
            NewsletterListResource::class,
        ]);
    }
}
