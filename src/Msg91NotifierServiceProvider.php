<?php

namespace YourVendor\Msg91Notifier;

use Illuminate\Support\ServiceProvider;
use YourVendor\Msg91Notifier\Services\Msg91Client;
use YourVendor\Msg91Notifier\Services\NotificationDispatcher;

class Msg91NotifierServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/msg91-notifier.php', 'msg91-notifier');

        $this->app->singleton(Msg91Client::class, fn () => new Msg91Client());
        $this->app->singleton('msg91-notifier', function ($app) {
            return new NotificationDispatcher($app->make(Msg91Client::class));
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/msg91-notifier.php' => config_path('msg91-notifier.php'),
            ], 'msg91-config');

            $this->publishes([
                __DIR__ . '/../database/migrations/' => database_path('migrations'),
            ], 'msg91-migrations');
        }
    }
}