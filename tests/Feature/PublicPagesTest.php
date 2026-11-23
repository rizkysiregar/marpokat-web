<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;

class PublicPagesTest extends ConsoleTestCase
{
    public function test_the_landing_page_and_the_docs_render_without_asking_the_server_anything(): void
    {
        Http::fake();

        $this->get('/')->assertOk()->assertSee('Add chat to your app')->assertSee('Get started');
        $this->get('/docs')->assertOk()->assertSee('Quickstart')->assertSee('api-marpokat');

        Http::assertNothingSent();
    }

    public function test_every_response_carries_the_security_headers(): void
    {
        $response = $this->get('/');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringNotContainsString("'unsafe-inline'", $csp);
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_a_guest_is_sent_to_sign_in_from_every_private_page(): void
    {
        Http::fake();

        foreach (['/app', '/app/projects/new', '/app/projects/abc', '/app/account', '/admin'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
        Http::assertNothingSent();
    }

    public function test_the_page_when_the_server_cannot_be_reached_is_readable(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('refused'));

        $this->get('/app', [])->assertRedirect('/login'); // not signed in: never asked

        $this->signedIn()->get('/app')->assertStatus(503)->assertSee('cannot reach Marpokat');
    }

    public function test_the_health_check_answers(): void
    {
        $this->get('/up')->assertOk();
    }
}
