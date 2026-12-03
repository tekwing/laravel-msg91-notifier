<?php

namespace Tekwing\Msg91Notifier;

use Illuminate\Support\ServiceProvider;
use Tekwing\Msg91Notifier\Console\InstallMsg91UiCommand;
use Tekwing\Msg91Notifier\Services\Msg91Client;
use Tekwing\Msg91Notifier\Services\NotificationDispatcher;

class Msg91NotifierServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/msg91-notifier.php', 'msg91-notifier');

        $this->app->singleton(Msg91Client::class, fn () => new Msg91Client());

        $this->app->singleton(NotificationDispatcher::class, function ($app) {
            return new NotificationDispatcher($app->make(Msg91Client::class));
        });

        $this->app->alias(NotificationDispatcher::class, 'msg91-notifier');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'msg91-notifier');

        $customRoutesPath = base_path('routes/msg.web.php');

        if (file_exists($customRoutesPath)) {
            $this->loadRoutesFrom($customRoutesPath);
        } elseif (config('msg91-notifier.ui.enabled', true)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallMsg91UiCommand::class,
            ]);

            $this->publishes([
                __DIR__ . '/../config/msg91-notifier.php' => config_path('msg91-notifier.php'),
            ], 'msg91-config');
        }
    }
}