<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;

class ProjectsTest extends ConsoleTestCase
{
    private const ID = '0191f0aa-0000-7000-8000-0000000000aa';

    public function test_a_new_project_shows_its_secret_once_and_never_again(): void
    {
        $this->fakeConsole([
            self::BASE.'/projects/'.self::ID => Http::response($this->project()),
            self::BASE.'/projects/'.self::ID.'/push' => Http::response(['configured' => false]),
            self::BASE.'/projects' => Http::response($this->project() + ['api_secret' => 'mps_TOPSECRET'], 201),
        ]);

        $response = $this->signedIn()->post('/app/projects', ['name' => 'My App'])->assertRedirect('/app/projects/'.self::ID)
            ->assertSessionHas('status', 'Project created. Copy the API secret below now: it is shown only once.');
        $this->assertSame(['name' => 'My App'], $this->lastRequest('POST', '/projects')->data());

        // the page after it shows the secret ...
        $first = $this->signedIn()->withSession(['secret' => ['value' => 'mps_TOPSECRET', 'created' => true]])->get('/app/projects/'.self::ID);
        $first->assertOk()->assertSee('mps_TOPSECRET')->assertSee('It is not shown again');
        // ... and a reload does not (the flash is spent), nor does any other page
        $this->get('/app/projects/'.self::ID)->assertDontSee('mps_TOPSECRET');
        $this->get('/app')->assertDontSee('mps_TOPSECRET');
    }

    public function test_pages_with_keys_are_never_cached(): void
    {
        $this->fakeConsole([
            self::BASE.'/projects/'.self::ID => Http::response($this->project()),
            self::BASE.'/projects/'.self::ID.'/push' => Http::response(['configured' => false]),
        ]);

        $cache = $this->signedIn()->get('/app/projects/'.self::ID)->assertOk()->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cache);
    }

    public function test_the_project_page_shows_the_public_key_but_says_the_secret_is_hidden(): void
    {
        $this->fakeConsole([
            self::BASE.'/projects/'.self::ID => Http::response($this->project()),
            self::BASE.'/projects/'.self::ID.'/push' => Http::response(['configured' => true, 'firebase_project_id' => 'my-fb', 'client_email' => 'fcm@my-fb.iam.gserviceaccount.com']),
        ]);

        $this->signedIn()->get('/app/projects/'.self::ID)->assertOk()
            ->assertSee('mpk_abc123')->assertSee('Hidden. It was shown once')->assertSee('my-fb')
            ->assertSee('fcm@my-fb.iam.gserviceaccount.com')->assertDontSee('mps_');
    }

    public function test_a_project_name_with_markup_is_shown_as_text(): void
    {
        $this->fakeConsole([
            self::BASE.'/projects' => Http::response(['projects' => [$this->project(['name' => '<script>alert(1)</script>'])]]),
        ]);

        $this->signedIn()->get('/app')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_the_server_refusing_an_unconfirmed_account_is_explained(): void
    {
        $this->fakeConsole([self::BASE.'/projects' => $this->error(403, 'email_not_verified', 'confirm your e-mail address first')]);
        // the list is not asked for by POST, so this goes to the create call
        Http::fake([
            self::BASE.'/me' => Http::response($this->account(['email_verified' => false])),
            self::BASE.'/projects' => $this->error(403, 'email_not_verified', 'confirm your e-mail address first'),
        ]);

        $this->signedIn()->from('/app/projects/new')->post('/app/projects', ['name' => 'X'])
            ->assertRedirect('/app/projects/new')->assertSessionHasErrors(['form' => 'confirm your e-mail address first']);
    }

    public function test_rotating_the_secret_needs_the_password_and_shows_the_new_secret_once(): void
    {
        $this->fakeConsole([self::BASE.'/projects/'.self::ID.'/rotate-secret' => Http::response(['api_secret' => 'mps_NEW'])]);

        $this->signedIn()->post('/app/projects/'.self::ID.'/rotate-secret', ['password' => 'a-good-password'])
            ->assertRedirect('/app/projects/'.self::ID)->assertSessionHas('secret', ['value' => 'mps_NEW', 'created' => false]);
        $this->assertSame(['password' => 'a-good-password'], $this->lastRequest('POST', '/rotate-secret')->data());

        $this->signedIn()->post('/app/projects/'.self::ID.'/rotate-secret', [])->assertSessionHasErrors('password');
    }

    public function test_a_wrong_password_is_shown_at_the_password_field(): void
    {
        $this->fakeConsole([self::BASE.'/projects/'.self::ID.'/rotate-secret' => $this->error(403, 'wrong_password', 'the password is not right')]);

        $this->signedIn()->from('/app/projects/'.self::ID)->post('/app/projects/'.self::ID.'/rotate-secret', ['password' => 'wrong-one-1'])
            ->assertRedirect('/app/projects/'.self::ID)->assertSessionHasErrors(['password' => 'the password is not right']);
    }

    public function test_settings_are_sent_with_the_checkboxes_as_booleans(): void
    {
        $this->fakeConsole([self::BASE.'/projects/'.self::ID => Http::response($this->project())]);

        $this->signedIn()->patch('/app/projects/'.self::ID, ['name' => 'Renamed', 'client_can_create_dm' => '1'])->assertRedirect()->assertSessionHas('status');
        $this->assertEquals(['name' => 'Renamed', 'client_can_create_dm' => true, 'client_can_create_group' => false], $this->lastRequest('PATCH', '/projects/'.self::ID)->data());
    }

    public function test_push_credentials_are_sent_with_the_password_and_not_echoed_back_on_failure(): void
    {
        $this->fakeConsole([self::BASE.'/projects/'.self::ID.'/push' => $this->error(400, 'validation_failed', 'bad', ['service_account' => 'is not a service account key'])]);

        $response = $this->signedIn()->from('/app/projects/'.self::ID)->put('/app/projects/'.self::ID.'/push', ['service_account' => '{"private_key":"KEY"}', 'password' => 'a-good-password']);
        $response->assertSessionHasErrors(['service_account' => 'is not a service account key']);
        $this->assertNull(session()->getOldInput('service_account'));
        $this->assertEquals(['service_account' => '{"private_key":"KEY"}', 'password' => 'a-good-password'], $this->lastRequest('PUT', '/push')->data());
    }

    public function test_switching_off_sends_the_flag_and_the_password(): void
    {
        $this->fakeConsole([self::BASE.'/projects/'.self::ID.'/disable' => Http::response($this->project(['disabled' => true]))]);

        $this->signedIn()->post('/app/projects/'.self::ID.'/disable', ['disabled' => '1', 'password' => 'a-good-password'])->assertSessionHas('status');
        $this->assertEquals(['disabled' => true, 'password' => 'a-good-password'], $this->lastRequest('POST', '/disable')->data());
    }

    public function test_someone_elses_project_is_not_found(): void
    {
        $this->fakeConsole([self::BASE.'/projects/'.self::ID => $this->error(404, 'not_found', 'project not found')]);

        $this->signedIn()->get('/app/projects/'.self::ID)->assertNotFound();
    }
}
