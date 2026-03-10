<?php

namespace Sabuj073\Bkash;

use Illuminate\Support\ServiceProvider;

class BkashServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/bkash.php', 'bkash');

        $this->app->singleton(BkashGateway::class, function ($app) {
            return new BkashGateway(config('bkash'));
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/bkash.php' => config_path('bkash.php'),
            ], 'bkash-config');
        }
    }
}
