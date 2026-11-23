<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class SignupProtectionTest extends ConsoleTestCase
{
    private const VERIFY = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private function turnstileOn(): void
    {
        config(['services.turnstile.site_key' => 'site-key-123', 'services.turnstile.secret_key' => 'secret-key-456']);
    }

    private function registration(array $extra = []): array
    {
        return ['name' => 'Ani', 'email' => 'ani@example.com', 'password' => 'a-good-password'] + $extra;
    }

    // ------------------------------------------------------------ Turnstile

    public function test_without_keys_the_forms_have_no_widget_and_nothing_is_asked_of_cloudflare(): void
    {
        Http::fake([self::BASE.'/auth/register' => Http::response(['message' => 'ok'], 201)]);

        $this->get('/register')->assertOk()->assertDontSee('cf-turnstile', false);
        $this->post('/register', $this->registration())->assertOk()->assertSee('Check your e-mail');

        Http::assertNotSent(fn (Request $r) => $r->url() === self::VERIFY);
    }

    public function test_with_keys_the_register_and_forgot_forms_show_the_widget_and_the_csp_allows_only_what_it_needs(): void
    {
        $this->turnstileOn();

        foreach (['/register', '/forgot-password'] as $path) {
            $response = $this->get($path)->assertOk();
            $response->assertSee('class="cf-turnstile"', false)->assertSee('data-sitekey="site-key-123"', false);
            $this->assertStringNotContainsString('secret-key-456', $response->getContent(), 'the secret key reached a page');
        }
        $csp = (string) $this->get('/register')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' https://challenges.cloudflare.com", $csp);
        $this->assertStringContainsString('frame-src https://challenges.cloudflare.com', $csp);
        $this->assertStringNotContainsString("'unsafe-inline'", $csp);

        $this->get('/login')->assertDontSee('cf-turnstile', false);
    }

    public function test_the_csp_stays_closed_when_turnstile_is_off(): void
    {
        $csp = (string) $this->get('/register')->headers->get('Content-Security-Policy');

        $this->assertStringNotContainsString('challenges.cloudflare.com', $csp);
        $this->assertStringContainsString("frame-src 'none'", $csp);
    }

    public function test_a_form_without_the_check_is_refused_and_the_server_is_not_called(): void
    {
        $this->turnstileOn();
        Http::fake();

        $this->from('/register')->post('/register', $this->registration())
            ->assertRedirect('/register')->assertSessionHasErrors(['captcha' => 'Please confirm you are not a robot and try again.']);

        Http::assertNothingSent();
    }

    public function test_a_passed_check_goes_on_to_the_server_and_cloudflare_is_told_the_visitors_address(): void
    {
        $this->turnstileOn();
        Http::fake([
            self::VERIFY => Http::response(['success' => true]),
            self::BASE.'/auth/register' => Http::response(['message' => 'ok'], 201),
        ]);

        $this->withHeader('CF-Connecting-IP', '203.0.113.7')
            ->post('/register', $this->registration(['cf-turnstile-response' => 'token-abc']))
            ->assertOk()->assertSee('Check your e-mail');

        Http::assertSent(fn (Request $r) => $r->url() === self::VERIFY
            && $r['secret'] === 'secret-key-456' && $r['response'] === 'token-abc' && $r['remoteip'] === '203.0.113.7');
        $this->assertNotNull($this->lastRequest('POST', '/auth/register'));
    }

    public function test_a_check_cloudflare_refuses_does_not_register_anyone(): void
    {
        $this->turnstileOn();
        Http::fake([self::VERIFY => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

        $this->from('/register')->post('/register', $this->registration(['cf-turnstile-response' => 'bad']))
            ->assertRedirect('/register')->assertSessionHasErrors('captcha');

        Http::assertSentCount(1); // only the question to Cloudflare
    }

    public function test_when_cloudflare_cannot_be_reached_the_form_fails_closed_with_a_readable_message(): void
    {
        $this->turnstileOn();
        Http::fake([self::VERIFY => fn () => throw new ConnectionException('timeout')]);

        $this->from('/register')->post('/register', $this->registration(['cf-turnstile-response' => 'x']))
            ->assertRedirect('/register')->assertSessionHasErrors(['captcha' => 'We could not check that you are not a robot. Please try again in a moment.']);
    }

    public function test_password_reset_is_protected_too_but_signing_in_is_not(): void
    {
        $this->turnstileOn();
        Http::fake([self::BASE.'/auth/forgot-password' => Http::response(null, 204), self::BASE.'/auth/login' => $this->error(401, 'invalid_credentials', 'wrong e-mail or password')]);

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'a@b.co'])->assertSessionHasErrors('captcha');
        $this->assertNull($this->lastRequest('POST', '/auth/forgot-password'));

        $this->from('/login')->post('/login', ['email' => 'a@b.co', 'password' => 'whatever-12'])->assertSessionHasErrors('form');
        $this->assertNotNull($this->lastRequest('POST', '/auth/login'), 'sign in must not need the check');
    }

    // ------------------------------------------------------------ closing sign up

    public function test_closed_sign_up_is_closed_everywhere_and_sign_in_still_works(): void
    {
        config(['marpokat.registration_open' => false]);
        Http::fake([self::BASE.'/auth/register' => Http::response(['message' => 'ok'], 201)]);

        $this->get('/register')->assertOk()->assertSee('Sign up is closed for now')->assertDontSee('name="password"', false);
        $this->post('/register', $this->registration())->assertForbidden();
        $this->assertNull($this->lastRequest('POST', '/auth/register'));

        // nothing invites people to a page that is closed
        $this->get('/')->assertOk()->assertDontSee('Create a free account')->assertDontSee('Get your API key');
        $this->get('/login')->assertOk()->assertDontSee('Create an account')->assertSee('name="password"', false);
        $this->assertStringNotContainsString(route('register'), $this->get('/')->getContent());
    }

    public function test_open_sign_up_is_the_default(): void
    {
        $this->get('/')->assertSee('Create a free account');
        $this->get('/register')->assertOk()->assertSee('name="password"', false);
    }

    // ------------------------------------------------------------ the legal pages

    public function test_the_legal_pages_are_public_linked_everywhere_and_say_what_the_service_keeps(): void
    {
        Http::fake();

        $this->get('/terms')->assertOk()->assertSee('Terms of Service')->assertSee('as it is');
        $this->get('/privacy')->assertOk()->assertSee('Privacy Policy')
            ->assertSee('argon2id')->assertSee('not end-to-end encrypted')->assertSee('Cloudflare')->assertSee('Firebase');
        Http::assertNothingSent();

        foreach (['/', '/docs', '/login', '/register', '/terms', '/privacy'] as $path) {
            $html = $this->get($path)->getContent();
            $this->assertStringContainsString(route('terms'), $html, "$path has no link to the terms");
            $this->assertStringContainsString(route('privacy'), $html, "$path has no link to the privacy policy");
        }
        $this->get('/register')->assertSee('By creating an account you agree');
    }

    public function test_the_contact_address_appears_only_when_one_is_configured(): void
    {
        $this->get('/privacy')->assertDontSee('mailto:', false);

        config(['marpokat.legal.contact_email' => 'hello@marpokat.example']);
        $this->get('/privacy')->assertSee('mailto:hello@marpokat.example', false);
        $this->get('/terms')->assertSee('mailto:hello@marpokat.example', false);
    }

    public function test_a_signed_in_visitor_can_read_them_too(): void
    {
        $this->fakeConsole();

        $this->signedIn()->get('/terms')->assertOk();
        $this->signedIn()->get('/privacy')->assertOk();
    }
}
