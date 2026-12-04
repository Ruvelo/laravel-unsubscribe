<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Ruvelo\Unsubscribe\Console\ImportSuppressions;
use Ruvelo\Unsubscribe\Console\ListSuppressions;
use Ruvelo\Unsubscribe\Listeners\EnforceUnsubscribes;

class UnsubscribeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/unsubscribe.php', 'unsubscribe');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'unsubscribe');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'unsubscribe');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'unsubscribe');

        Event::listen(NotificationSending::class, [EnforceUnsubscribes::class, 'notificationSending']);
        Event::listen([NotificationSent::class, NotificationFailed::class], [EnforceUnsubscribes::class, 'notificationDone']);
        Event::listen(MessageSending::class, [EnforceUnsubscribes::class, 'messageSending']);

        if (config('unsubscribe.routes', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if (config('unsubscribe.run_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([ListSuppressions::class, ImportSuppressions::class]);

            $this->publishes([
                __DIR__.'/../config/unsubscribe.php' => config_path('unsubscribe.php'),
            ], 'unsubscribe-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/unsubscribe'),
            ], 'unsubscribe-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/unsubscribe'),
            ], 'unsubscribe-lang');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'unsubscribe-migrations');
        }
    }
}
