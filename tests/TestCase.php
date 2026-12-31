<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use MoonShine\Laravel\Providers\MoonShineServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use SchilinskiAlexander\MoonShineNewsletter\Providers\NewsletterServiceProvider;
use SchilinskiAlexander\MoonShineShop\Providers\ShopServiceProvider;
use SchilinskiAlexander\MoonShineTranslatable\Providers\TranslatableServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            MoonShineServiceProvider::class,
            MediaLibraryServiceProvider::class,
            TranslatableServiceProvider::class,
            ShopServiceProvider::class,
            NewsletterServiceProvider::class,
        ];
    }

    /**
     * Media-Tabelle aus spatie/laravel-medialibrary (wird dort nur als Vorlage ausgeliefert).
     */
    protected function defineDatabaseMigrations(): void
    {
        $migration = include __DIR__.'/../vendor/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub';
        $migration->up();
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.locale', 'de');
        $app['config']->set('app.fallback_locale', 'de');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('t', 32)));
        $app['config']->set('moonshine-shop.user_model', User::class);
    }
}
