<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Cloudflare Turnstile. It is only asked for where a robot would do harm (sign up, which makes accounts, and password
 * reset, which sends e-mail). Sign in has the server's own limits. It fails closed: when Cloudflare cannot be reached,
 * the form says to try again rather than letting robots through.
 */
class Turnstile
{
    public function enabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public function siteKey(): string
    {
        return (string) config('services.turnstile.site_key');
    }

    /** @throws ValidationException when the check was not passed */
    public function assert(Request $request): void
    {
        if (! $this->enabled()) {
            return;
        }
        $token = (string) $request->input('cf-turnstile-response');
        if ($token === '' || strlen($token) > 2048) {
            throw $this->failure('Please confirm you are not a robot and try again.');
        }

        try {
            $response = Http::asForm()->timeout(5)->post((string) config('services.turnstile.verify_url'), [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $request->header('CF-Connecting-IP') ?: $request->ip(),
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Turnstile unreachable', ['reason' => $e->getMessage()]);
            throw $this->failure('We could not check that you are not a robot. Please try again in a moment.');
        }

        if (! $response->successful() || $response->json('success') !== true) {
            Log::info('Turnstile refused a form', ['errors' => $response->json('error-codes')]);
            throw $this->failure('The check did not pass. Please try again.');
        }
    }

    private function failure(string $message): ValidationException
    {
        return ValidationException::withMessages(['captcha' => $message]);
    }
}
