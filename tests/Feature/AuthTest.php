<?php

namespace Tests\Feature;

use App\Services\Console\ConsoleClient;
use Illuminate\Support\Facades\Http;

class AuthTest extends ConsoleTestCase
{
    public function test_register_sends_what_was_typed_with_the_service_key_and_the_visitors_address(): void
    {
        Http::fake([self::BASE.'/auth/register' => Http::response(['message' => 'ok'], 201)]);

        $this->withHeader('CF-Connecting-IP', '203.0.113.7')
            ->post('/register', ['name' => 'Ani', 'email' => 'Ani@Example.com', 'password' => 'a-good-password'])
            ->assertOk()->assertSee('Check your e-mail')->assertSee('Ani@Example.com');

        $request = $this->lastRequest('POST', '/auth/register');
        $this->assertEquals(['name' => 'Ani', 'email' => 'Ani@Example.com', 'password' => 'a-good-password'], $request->data());
        $this->assertSame('test-service-key', $request->header('X-Console-Key')[0]);
        $this->assertSame('203.0.113.7', $request->header('X-Client-IP')[0]);
    }

    public function test_the_visitors_address_falls_back_to_the_connection_when_cloudflare_did_not_say(): void
    {
        Http::fake([self::BASE.'/auth/forgot-password' => Http::response(null, 204)]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])->post('/forgot-password', ['email' => 'a@b.co']);
        $this->assertSame('198.51.100.9', $this->lastRequest('POST', '/auth/forgot-password')->header('X-Client-IP')[0]);

        $this->withHeader('CF-Connecting-IP', 'not an address')->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])->post('/forgot-password', ['email' => 'a@b.co']);
        $this->assertSame('198.51.100.9', $this->lastRequest('POST', '/auth/forgot-password')->header('X-Client-IP')[0]);
    }

    public function test_what_the_server_says_is_wrong_with_a_field_is_shown_at_that_field(): void
    {
        Http::fake([self::BASE.'/auth/register' => $this->error(400, 'validation_failed', 'validation failed', ['password' => 'must be at least 10 characters'])]);

        $this->from('/register')->post('/register', ['name' => 'Ani', 'email' => 'ani@example.com', 'password' => 'short'])
            ->assertRedirect('/register')->assertSessionHasErrors(['password' => 'must be at least 10 characters']);
    }

    public function test_login_keeps_the_console_token_and_the_page_after_it_is_open(): void
    {
        $this->fakeConsole([
            self::BASE.'/auth/login' => Http::response(['token' => 'mpc_abc', 'expires_at' => '2026-11-23T20:00:00Z', 'account' => $this->account()]),
        ]);

        $this->post('/login', ['email' => 'ani@example.com', 'password' => 'a-good-password'])->assertRedirect('/app');
        $this->assertSame('mpc_abc', session(ConsoleClient::SESSION_KEY));

        $this->get('/app')->assertOk()->assertSee('My App')->assertSee('ani@example.com');
        $this->assertSame('Bearer mpc_abc', $this->lastRequest('GET', '/me')->header('Authorization')[0]);
    }

    public function test_the_password_is_never_put_back_in_a_form_and_wrong_credentials_are_explained(): void
    {
        Http::fake([self::BASE.'/auth/login' => $this->error(401, 'invalid_credentials', 'wrong e-mail or password')]);

        $response = $this->from('/login')->post('/login', ['email' => 'ani@example.com', 'password' => 'nope-nope-nope']);
        $response->assertRedirect('/login')->assertSessionHasErrors('form');
        $this->assertNull(session()->getOldInput('password'));
        $this->assertNull(session(ConsoleClient::SESSION_KEY));
        $this->get('/login')->assertSee('wrong e-mail or password')->assertDontSee('nope-nope-nope');
    }

    public function test_too_many_attempts_say_when_to_try_again(): void
    {
        Http::fake([self::BASE.'/auth/login' => Http::response(['error' => ['code' => 'rate_limited', 'message' => 'x']], 429, ['Retry-After' => '180'])]);

        $this->from('/login')->post('/login', ['email' => 'ani@example.com', 'password' => 'whatever-1'])->assertSessionHasErrors('form');
        $this->get('/login')->assertSee('Too many attempts')->assertSee('3 minute');
    }

    public function test_a_session_the_server_ended_sends_the_visitor_to_sign_in_and_forgets_the_token(): void
    {
        Http::fake([self::BASE.'/me' => $this->error(401, 'unauthenticated', 'sign in first')]);

        $this->signedIn()->get('/app')->assertRedirect('/login');
        $this->assertNull(session(ConsoleClient::SESSION_KEY));
    }

    public function test_logout_tells_the_server_and_forgets_everything(): void
    {
        $this->fakeConsole([self::BASE.'/auth/logout' => Http::response(null, 204)]);

        $this->signedIn()->post('/logout')->assertRedirect('/');
        $this->assertNotNull($this->lastRequest('POST', '/auth/logout'));
        $this->assertNull(session(ConsoleClient::SESSION_KEY));
        $this->get('/app')->assertRedirect('/login');
    }

    public function test_logout_works_even_when_the_server_is_down(): void
    {
        Http::fake([
            self::BASE.'/me' => Http::response($this->account()),
            self::BASE.'/auth/logout' => fn () => throw new \Illuminate\Http\Client\ConnectionException('down'),
        ]);

        $this->signedIn()->post('/logout')->assertRedirect('/');
        $this->assertNull(session(ConsoleClient::SESSION_KEY));
    }

    public function test_the_pages_with_forms_are_never_kept_by_a_browser(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password?token=x'] as $path) {
            $this->get($path)->assertOk();
            $this->assertStringContainsString('no-store', $this->get($path)->headers->get('Cache-Control'), $path);
        }
    }

    public function test_an_expired_form_is_explained_on_the_form_not_with_a_bare_419(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_expired', fn () => throw new \Illuminate\Session\TokenMismatchException('CSRF token mismatch.'));

        $this->from('/login')->post('/_expired')->assertRedirect('/login')->assertSessionHas('status', 'That page had expired. Please try again.');
        $this->get('/login')->assertSee('That page had expired');
    }

    public function test_redirects_stay_on_https_even_when_the_proxy_in_front_says_http(): void
    {
        // Cloudflare speaks https to the visitor; the ingress speaks http to the pod and says so. APP_URL decides.
        config(['app.url' => 'https://app.example.test']);
        (new \App\Providers\AppServiceProvider($this->app))->boot();
        $this->fakeConsole([
            self::BASE.'/auth/login' => Http::response(['token' => 'mpc_abc', 'expires_at' => '2026-11-23T20:00:00Z', 'account' => $this->account()]),
        ]);

        $response = $this->withHeader('X-Forwarded-Proto', 'http')->withHeader('Host', 'app.example.test')
            ->post('/login', ['email' => 'ani@example.com', 'password' => 'a-good-password']);

        $response->assertRedirect();
        $this->assertStringStartsWith('https://', $response->headers->get('Location'));
        $this->assertStringContainsString('/app', $response->headers->get('Location'));
    }

    public function test_signing_in_welcomes_the_person_by_name(): void
    {
        $this->fakeConsole([
            self::BASE.'/auth/login' => Http::response(['token' => 'mpc_abc', 'expires_at' => '2026-11-23T20:00:00Z', 'account' => $this->account(['name' => 'Ani'])]),
        ]);

        $this->post('/login', ['email' => 'ani@example.com', 'password' => 'a-good-password'])->assertSessionHas('status', 'Welcome back, Ani.');
        $this->get('/app')->assertSee('Welcome back, Ani.');
    }

    public function test_a_signed_in_visitor_does_not_see_the_sign_in_pages(): void
    {
        $this->signedIn()->get('/login')->assertRedirect('/app');
        $this->signedIn()->get('/register')->assertRedirect('/app');
    }

    public function test_the_verification_link_confirms_or_explains(): void
    {
        Http::fake([self::BASE.'/auth/verify-email' => Http::sequence()->push(null, 204)->push(['error' => ['code' => 'bad_request', 'message' => 'x']], 400)]);

        $this->get('/verify-email?token=abc')->assertOk()->assertSee('E-mail confirmed');
        $this->assertSame(['token' => 'abc'], $this->lastRequest('POST', '/auth/verify-email')->data());
        $this->get('/verify-email?token=abc')->assertOk()->assertSee('This link does not work');
        $this->get('/verify-email')->assertNotFound();
    }

    public function test_the_unverified_banner_offers_to_send_the_e_mail_again(): void
    {
        $this->fakeConsole([self::BASE.'/auth/resend-verification' => Http::response(null, 204)], ['email_verified' => false]);

        $this->signedIn()->get('/app')->assertSee('Confirm your e-mail address')->assertSee('Send it again');
        $this->signedIn()->post('/resend-verification')->assertRedirect()->assertSessionHas('status');
    }

    public function test_reset_password_carries_the_token_from_the_link(): void
    {
        Http::fake([self::BASE.'/auth/reset-password' => Http::response(null, 204)]);

        $this->get('/reset-password?token=tok123')->assertOk()->assertSee('value="tok123"', false);
        $this->post('/reset-password', ['token' => 'tok123', 'password' => 'a-brand-new-pass'])->assertRedirect('/login');
        $this->assertEquals(['token' => 'tok123', 'password' => 'a-brand-new-pass'], $this->lastRequest('POST', '/auth/reset-password')->data());
    }

    public function test_forgot_password_gives_the_same_answer_whatever_the_server_knows(): void
    {
        Http::fake([self::BASE.'/auth/forgot-password' => Http::response(null, 204)]);

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'anyone@example.com'])
            ->assertRedirect('/forgot-password')->assertSessionHas('status');
    }
}
