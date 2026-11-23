<?php

namespace App\Http\Controllers;

use App\Services\Console\ConsoleClient;
use App\Services\Turnstile;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly ConsoleClient $console, private readonly Turnstile $turnstile) {}

    public function registerForm()
    {
        return config('marpokat.registration_open') ? view('auth.register') : view('auth.closed');
    }

    public function register(Request $request)
    {
        // closed means closed: not only the page, the form too
        abort_unless(config('marpokat.registration_open'), 403, 'Sign up is closed for now.');
        $this->turnstile->assert($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
        ]);
        $this->console->register($data['email'], $data['password'], $data['name']);

        // the same page for a new and a known address: the server does not say which, neither do we
        return view('auth.check-email', ['email' => $data['email']]);
    }

    public function verify(Request $request)
    {
        $token = (string) $request->query('token');
        abort_if($token === '' || strlen($token) > 200, 404);
        try {
            $this->console->verifyEmail($token);
        } catch (\App\Services\Console\ConsoleException $e) {
            if ($e->status === 400) {
                return view('auth.verified', ['ok' => false]);
            }
            throw $e;
        }

        return view('auth.verified', ['ok' => true]);
    }

    public function resend()
    {
        $this->console->resendVerification();

        return back()->with('status', 'We sent the e-mail again. It can take a minute to arrive.');
    }

    public function loginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:1024'],
        ]);
        $session = $this->console->login($data['email'], $data['password']);

        // a new session id at sign in, so a session id someone planted before it is worthless
        $request->session()->regenerate();
        $request->session()->put(ConsoleClient::SESSION_KEY, $session['token']);

        return redirect()->intended(route('projects.index'))->with('status', 'Welcome back, '.($session['account']['name'] ?? '').'.');
    }

    public function logout(Request $request)
    {
        try {
            $this->console->logout();
        } catch (\App\Services\Console\ConsoleException) {
            // the session is dropped here either way
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    public function forgotForm()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $this->turnstile->assert($request);
        $data = $request->validate(['email' => ['required', 'string', 'max:254']]);
        $this->console->forgotPassword($data['email']);

        return back()->with('status', 'If that address has an account, an e-mail with a link to choose a new password is on its way.');
    }

    public function resetForm(Request $request)
    {
        return view('auth.reset', ['token' => (string) $request->query('token')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:128'],
        ]);
        $this->console->resetPassword($data['token'], $data['password']);

        return redirect()->route('login')->with('status', 'Your password is changed. Sign in with the new one.');
    }
}
