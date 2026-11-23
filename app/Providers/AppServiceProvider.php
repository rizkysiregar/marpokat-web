<?php

namespace App\Providers;

use App\Services\Console\ConsoleClient;
use Illuminate\Support\Facades\URL;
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
        // The site is served over HTTPS by Cloudflare, but the ingress in front of the pod talks plain HTTP to it and tells it
        // so (X-Forwarded-Proto: http). Left alone, every redirect and link would say http://: a browser on an https page
        // refuses to follow a form's redirect to http (and the CSP's form-action says no), so a login or a new project
        // looked like it did nothing. APP_URL is the truth.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
