<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;

class AccountAndAdminTest extends ConsoleTestCase
{
    public function test_the_account_page_lists_sessions_and_security_events(): void
    {
        $this->fakeConsole([
            self::BASE.'/me/sessions' => Http::response(['sessions' => [['id' => 'a', 'current' => true, 'ip' => '203.0.113.7', 'user_agent' => 'Firefox', 'created_at' => '2026-11-22T10:00:00Z', 'last_seen_at' => '2026-11-22T10:05:00Z']]]),
            self::BASE.'/me/audit*' => Http::response(['events' => [['action' => 'secret_rotated', 'target' => 'my-app', 'ip' => '203.0.113.7', 'at' => '2026-11-22T10:06:00Z']]]),
        ]);

        $this->signedIn()->get('/app/account')->assertOk()->assertSee('This session')->assertSee('203.0.113.7')->assertSee('secret rotated')->assertSee('my-app');
    }

    public function test_changing_the_password_sends_both_and_says_other_sessions_ended(): void
    {
        $this->fakeConsole([self::BASE.'/me/password' => Http::response(null, 204)]);

        $this->signedIn()->put('/app/account/password', ['current_password' => 'a-good-password', 'new_password' => 'another-good-pass'])
            ->assertRedirect()->assertSessionHas('status');
        $this->assertEquals(['current_password' => 'a-good-password', 'new_password' => 'another-good-pass'], $this->lastRequest('PUT', '/me/password')->data());
    }

    public function test_the_admin_pages_are_closed_to_normal_accounts_without_asking_for_data(): void
    {
        $this->fakeConsole();

        $this->signedIn()->get('/admin')->assertForbidden();
        $this->signedIn()->post('/admin/accounts/x/disable', ['disabled' => 1])->assertForbidden();
        $this->signedIn()->post('/admin/projects/x/disable', ['disabled' => 1])->assertForbidden();
        $this->assertNull($this->lastRequest('GET', '/admin/stats'));
    }

    public function test_an_administrator_sees_the_platform_and_can_switch_things_off(): void
    {
        $this->fakeConsole([
            self::BASE.'/admin/stats' => Http::response(['accounts' => 12, 'projects' => 5, 'active_projects' => 4, 'users' => 300, 'channels' => 80, 'messages' => 12345]),
            self::BASE.'/admin/accounts*' => Http::response(['accounts' => [$this->account(['id' => 'other', 'email' => 'bo@example.com', 'name' => 'Bo'])], 'next_cursor' => 'cur1']),
            self::BASE.'/admin/projects' => Http::response(['projects' => [$this->project(['owner_email' => 'bo@example.com'])]]),
            self::BASE.'/admin/accounts/other/disable' => Http::response($this->account(['disabled' => true])),
        ], ['is_platform_admin' => true]);

        $this->signedIn()->get('/admin')->assertOk()->assertSee('12,345')->assertSee('bo@example.com')->assertSee('Next accounts');
        $this->signedIn()->post('/admin/accounts/other/disable', ['disabled' => '1'])->assertSessionHas('status');
        $this->assertEquals(['disabled' => true], $this->lastRequest('POST', '/admin/accounts/other/disable')->data());
    }

    public function test_the_admin_link_is_not_in_the_menu_of_normal_accounts(): void
    {
        $this->fakeConsole();
        $this->signedIn()->get('/app')->assertOk()->assertDontSee('>Admin<', false);
    }

    public function test_the_admin_link_is_in_the_menu_of_administrators(): void
    {
        $this->fakeConsole([], ['is_platform_admin' => true]);
        $this->signedIn()->get('/app')->assertOk()->assertSee('>Admin<', false);
    }
}
