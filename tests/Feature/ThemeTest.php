<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;

class ThemeTest extends ConsoleTestCase
{
    public function test_the_public_pages_use_the_theme_without_calling_other_sites(): void
    {
        Http::fake();

        foreach (['/', '/docs', '/login', '/register', '/forgot-password'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            $this->assertStringContainsString('rel="icon"', $html, $path);
            $this->assertStringContainsString('theme-init.js', $html, $path);
            $this->assertStringContainsString('data-theme-toggle', $html, $path);
            $this->assertStringContainsString('mp-logo-skin', $html, "$path has no logo");
            // everything comes from this site: the fonts are bundled, nothing is fetched from Google
            $this->assertStringNotContainsString('fonts.googleapis', $html, $path);
            $this->assertStringNotContainsString('fonts.gstatic', $html, $path);
            // the CSP forbids inline script and style; the page must not need either
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/i', $html, "$path has an inline script");
            $this->assertDoesNotMatchRegularExpression('/<style[\s>]/i', $html, "$path has an inline style block");
            // no mode is forced: without a stored choice the theme follows the system
            $this->assertDoesNotMatchRegularExpression('/<html[^>]*data-theme/i', $html, $path);
        }
    }

    public function test_the_dashboard_uses_the_theme_too(): void
    {
        $this->fakeConsole();

        $html = $this->signedIn()->get('/app')->assertOk()->getContent();

        $this->assertStringContainsString('data-theme-toggle', $html);
        $this->assertStringContainsString('mp-avatar', $html);          // the drop shaped avatar of the signed in person
        $this->assertStringContainsString('bg-mp-skin', $html);         // the dark green bar
        $this->assertStringNotContainsString('slate-', $html);          // nothing left of the old palette
    }

    public function test_no_page_needs_an_inline_style_because_the_csp_forbids_it(): void
    {
        $id = '0191f0aa-0000-7000-8000-0000000000aa';
        $this->fakeConsole([
            self::BASE.'/projects/'.$id => Http::response($this->project()),
            self::BASE.'/projects/'.$id.'/push' => Http::response(['configured' => true, 'firebase_project_id' => 'fb', 'client_email' => 'a@b.iam.gserviceaccount.com']),
            self::BASE.'/me/sessions' => Http::response(['sessions' => []]),
            self::BASE.'/me/audit*' => Http::response(['events' => []]),
            self::BASE.'/admin/stats' => Http::response(['accounts' => 1, 'projects' => 1, 'active_projects' => 1, 'users' => 1, 'channels' => 1, 'messages' => 1]),
            self::BASE.'/admin/accounts*' => Http::response(['accounts' => [$this->account()], 'next_cursor' => null]),
            self::BASE.'/admin/projects' => Http::response(['projects' => [$this->project(['owner_email' => 'ani@example.com'])]]),
        ], ['is_platform_admin' => true]);

        foreach (['/app', '/app/projects/new', '/app/projects/'.$id, '/app/account', '/admin'] as $path) {
            $html = $this->signedIn()->get($path)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/\sstyle="/i', $html, "$path has an inline style attribute");
        }
        foreach (['/', '/docs', '/login'] as $path) {
            $this->assertDoesNotMatchRegularExpression('/\sstyle="/i', $this->get($path)->getContent(), "$path has an inline style attribute");
        }
    }

    public function test_the_avatar_is_a_drop_with_initials_and_a_name_for_screen_readers(): void
    {
        $html = view('components.avatar', ['name' => 'Sari Wulandari', 'size' => 40])->render();

        $this->assertStringContainsString('mp-avatar', $html);
        $this->assertStringContainsString('size-10', $html);
        $this->assertStringContainsString('>SW</span>', $html);
        $this->assertStringContainsString('role="img" aria-label="Sari Wulandari"', $html);
        // the same name always gets the same tone
        $this->assertSame($html, view('components.avatar', ['name' => 'Sari Wulandari', 'size' => 40])->render());
    }

    public function test_the_stored_favicon_and_mode_script_are_served(): void
    {
        $this->assertFileExists(public_path('favicon.svg'));
        $this->assertFileExists(public_path('theme-init.js'));
        $this->assertStringContainsString("localStorage.getItem('mp-theme')", (string) file_get_contents(public_path('theme-init.js')));
    }
}
