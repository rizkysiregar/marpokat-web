<?php

namespace App\Providers;

use App\Services\Console\ConsoleClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // one client per request: it reads the session token, address and browser of that request
        $this->app->scoped(ConsoleClient::class, fn ($app) => new ConsoleClient($app['request']));
    }

    public function boot(): void
    {
        //
    }
}
