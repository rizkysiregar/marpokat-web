<?php

namespace Tests\Feature;

use App\Services\Console\ConsoleClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Helpers to pretend to be the Marpokat server's Console API. */
abstract class ConsoleTestCase extends TestCase
{
    protected const BASE = 'http://console.test/console/v1';

    /** @return array<string, mixed> */
    protected function account(array $over = []): array
    {
        return array_merge([
            'id' => '0191f0aa-0000-7000-8000-000000000001', 'email' => 'ani@example.com', 'name' => 'Ani',
            'email_verified' => true, 'is_platform_admin' => false, 'disabled' => false, 'created_at' => '2026-11-01T00:00:00Z',
        ], $over);
    }

    /** @return array<string, mixed> */
    protected function project(array $over = []): array
    {
        return array_merge([
            'id' => '0191f0aa-0000-7000-8000-0000000000aa', 'slug' => 'my-app', 'name' => 'My App', 'api_key' => 'mpk_abc123',
            'client_can_create_dm' => false, 'client_can_create_group' => false, 'push_configured' => false,
            'disabled' => false, 'created_at' => '2026-11-02T00:00:00Z',
            'usage' => ['users' => 3, 'channels' => 2, 'messages' => 40],
        ], $over);
    }

    protected function error(int $status, string $code, string $message, array $fields = []): \Illuminate\Http\Client\PromiseInterface|\GuzzleHttp\Promise\PromiseInterface
    {
        $body = ['error' => ['code' => $code, 'message' => $message]];
        if ($fields) {
            $body['error']['details'] = ['fields' => $fields];
        }

        return Http::response($body, $status);
    }

    /** A visitor with a Console session. */
    protected function signedIn(array $account = []): static
    {
        return $this->withSession([ConsoleClient::SESSION_KEY => 'mpc_session-token']);
    }

    /** Fakes for a signed-in visitor; extra routes can be added. */
    protected function fakeConsole(array $routes = [], array $account = []): void
    {
        Http::fake(array_merge([
            self::BASE.'/me' => Http::response($this->account($account)),
            self::BASE.'/projects' => Http::response(['projects' => [$this->project()]]),
        ], $routes));
    }

    /** The calls that were made to the Console API, as [method, path, body]. */
    protected function sent(): array
    {
        return Http::recorded()->map(fn (array $pair) => [
            $pair[0]->method(), parse_url($pair[0]->url(), PHP_URL_PATH), $pair[0]->data(),
        ])->values()->all();
    }

    protected function lastRequest(string $method, string $path): ?Request
    {
        $found = null;
        Http::recorded()->each(function (array $pair) use (&$found, $method, $path) {
            if ($pair[0]->method() === $method && str_ends_with(parse_url($pair[0]->url(), PHP_URL_PATH), $path)) {
                $found = $pair[0];
            }
        });

        return $found;
    }
}
