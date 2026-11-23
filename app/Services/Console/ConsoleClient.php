<?php

namespace App\Services\Console;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The only way this app reads or writes data: the Marpokat server's Console API (spec/console.yaml).
 *
 * Every call carries the service key. The signed-in visitor's session token, address and browser are taken from the
 * request, so the server's limits and audit log see the person and not this app.
 */
class ConsoleClient
{
    public const SESSION_KEY = 'console.token';

    public function __construct(private readonly Request $request) {}

    // ---------------------------------------------------------------- auth

    public function register(string $email, string $password, string $name): void
    {
        $this->call('POST', '/auth/register', compact('email', 'password', 'name'));
    }

    public function verifyEmail(string $token): void
    {
        $this->call('POST', '/auth/verify-email', ['token' => $token]);
    }

    public function resendVerification(): void
    {
        $this->call('POST', '/auth/resend-verification', auth: true);
    }

    /** @return array{token: string, expires_at: string, account: array<string, mixed>} */
    public function login(string $email, string $password): array
    {
        return $this->call('POST', '/auth/login', compact('email', 'password'));
    }

    public function logout(): void
    {
        $this->call('POST', '/auth/logout', auth: true);
    }

    public function forgotPassword(string $email): void
    {
        $this->call('POST', '/auth/forgot-password', compact('email'));
    }

    public function resetPassword(string $token, string $password): void
    {
        $this->call('POST', '/auth/reset-password', compact('token', 'password'));
    }

    // ---------------------------------------------------------------- account

    /** @return array<string, mixed> */
    public function me(): array
    {
        return $this->call('GET', '/me', auth: true);
    }

    /** @return array<string, mixed> */
    public function updateName(string $name): array
    {
        return $this->call('PATCH', '/me', ['name' => $name], auth: true);
    }

    public function changePassword(string $current, string $new): void
    {
        $this->call('PUT', '/me/password', ['current_password' => $current, 'new_password' => $new], auth: true);
    }

    /** @return list<array<string, mixed>> */
    public function sessions(): array
    {
        return $this->call('GET', '/me/sessions', auth: true)['sessions'] ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function audit(int $limit = 50): array
    {
        return $this->call('GET', '/me/audit', ['limit' => $limit], auth: true)['events'] ?? [];
    }

    // ---------------------------------------------------------------- projects

    /** @return list<array<string, mixed>> */
    public function projects(): array
    {
        return $this->call('GET', '/projects', auth: true)['projects'] ?? [];
    }

    /** @return array<string, mixed> with `api_secret`, shown once */
    public function createProject(string $name, ?string $slug): array
    {
        return $this->call('POST', '/projects', array_filter(['name' => $name, 'slug' => $slug], fn ($v) => $v !== null && $v !== ''), auth: true);
    }

    /** @return array<string, mixed> */
    public function project(string $id): array
    {
        return $this->call('GET', '/projects/'.rawurlencode($id), auth: true);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public function updateProject(string $id, array $changes): array
    {
        return $this->call('PATCH', '/projects/'.rawurlencode($id), $changes, auth: true);
    }

    public function rotateSecret(string $id, string $password): string
    {
        return $this->call('POST', '/projects/'.rawurlencode($id).'/rotate-secret', compact('password'), auth: true)['api_secret'];
    }

    /** @return array<string, mixed> */
    public function push(string $id): array
    {
        return $this->call('GET', '/projects/'.rawurlencode($id).'/push', auth: true);
    }

    /** @return array<string, mixed> */
    public function setPush(string $id, string $serviceAccount, string $password): array
    {
        return $this->call('PUT', '/projects/'.rawurlencode($id).'/push', ['service_account' => $serviceAccount, 'password' => $password], auth: true);
    }

    public function removePush(string $id, string $password): void
    {
        $this->call('DELETE', '/projects/'.rawurlencode($id).'/push', compact('password'), auth: true);
    }

    /** @return array<string, mixed> */
    public function setProjectDisabled(string $id, bool $disabled, string $password): array
    {
        return $this->call('POST', '/projects/'.rawurlencode($id).'/disable', compact('disabled', 'password'), auth: true);
    }

    // ---------------------------------------------------------------- platform admin

    /** @return array{accounts: list<array<string, mixed>>, next_cursor: ?string} */
    public function adminAccounts(?string $cursor = null): array
    {
        return $this->call('GET', '/admin/accounts', array_filter(['limit' => 50, 'cursor' => $cursor]), auth: true);
    }

    /** @return array<string, mixed> */
    public function adminSetAccountDisabled(string $id, bool $disabled): array
    {
        return $this->call('POST', '/admin/accounts/'.rawurlencode($id).'/disable', compact('disabled'), auth: true);
    }

    /** @return list<array<string, mixed>> */
    public function adminProjects(): array
    {
        return $this->call('GET', '/admin/projects', auth: true)['projects'] ?? [];
    }

    /** @return array<string, mixed> */
    public function adminSetProjectDisabled(string $id, bool $disabled): array
    {
        return $this->call('POST', '/admin/projects/'.rawurlencode($id).'/disable', compact('disabled'), auth: true);
    }

    /** @return array<string, int> */
    public function adminStats(): array
    {
        return $this->call('GET', '/admin/stats', auth: true);
    }

    // ---------------------------------------------------------------- transport

    /**
     * @param  array<string, mixed>|null  $body  JSON body, or the query string of a GET
     * @return array<string, mixed>
     */
    private function call(string $method, string $path, ?array $body = null, bool $auth = false): array
    {
        $request = $this->pending();
        if ($auth) {
            $token = $this->request->session()->get(self::SESSION_KEY);
            if (! is_string($token) || $token === '') {
                throw new ConsoleException(401, 'unauthenticated', 'Sign in first.');
            }
            $request = $request->withToken($token);
        }

        try {
            $response = match ($method) {
                'GET' => $request->get($path, $body ?? []),
                default => $request->send($method, $path, $body === null ? [] : ['json' => $body]),
            };
        } catch (ConnectionException $e) {
            // the person sees "cannot reach Marpokat"; the log says why (refused, timed out, name not found)
            Log::warning('Console API unreachable', ['path' => $path, 'reason' => $e->getMessage()]);
            throw new ConsoleException(0, 'unreachable', 'Marpokat could not be reached.');
        }

        if ($response->successful()) {
            return $response->json() ?? [];
        }

        if ($response->serverError()) {
            Log::warning('Console API answered with an error', ['path' => $path, 'status' => $response->status(), 'body' => substr($response->body(), 0, 300)]);
        }

        throw $this->failure($response);
    }

    private function pending(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.console.url'), '/'))
            ->withHeaders([
                'X-Console-Key' => (string) config('services.console.key'),
                'X-Client-IP' => $this->clientIp(),
                'X-Client-User-Agent' => substr((string) $this->request->userAgent(), 0, 300),
            ])
            ->acceptJson()
            ->timeout((int) config('services.console.timeout', 10));
    }

    /** The visitor's address: Cloudflare puts it in CF-Connecting-IP; the proxies in front put it in X-Forwarded-For. */
    public function clientIp(): string
    {
        $cf = (string) $this->request->header('CF-Connecting-IP');
        if ($cf !== '' && filter_var($cf, FILTER_VALIDATE_IP)) {
            return $cf;
        }

        return (string) $this->request->ip();
    }

    private function failure(Response $response): ConsoleException
    {
        $error = $response->json('error') ?? [];
        $fields = $error['details']['fields'] ?? [];

        return new ConsoleException(
            $response->status(),
            (string) ($error['code'] ?? 'http_'.$response->status()),
            (string) ($error['message'] ?? 'Something went wrong.'),
            is_array($fields) ? array_map('strval', $fields) : [],
            $response->status() === 429 ? (int) $response->header('Retry-After') : null,
        );
    }
}
