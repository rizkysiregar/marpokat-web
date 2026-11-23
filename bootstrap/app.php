<?php

use App\Http\Middleware\NoStore;
use App\Http\Middleware\RedirectIfSignedIn;
use App\Http\Middleware\RequireAdmin;
use App\Http\Middleware\RequireSession;
use App\Http\Middleware\SecurityHeaders;
use App\Services\Console\ConsoleClient;
use App\Services\Console\ConsoleException;
use Illuminate\Foundation\Application;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // for the probes of the cluster, outside the web middleware: no view, no session, no call to the server
        then: function () {
            Route::get('/up', fn () => response('ok', 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // behind Cloudflare and the ingress: the address of the visitor is in the forwarding headers
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'signed.in' => RequireSession::class,
            'guest.only' => RedirectIfSignedIn::class,
            'admin' => RequireAdmin::class,
            'no.store' => NoStore::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // wrong passwords, ended sessions and validation answers are normal: only a server that cannot be reached is worth a log line
        $exceptions->dontReportWhen(fn (\Throwable $e) => $e instanceof ConsoleException && ! $e->unreachable());
        // never put these back into a form after an error
        $exceptions->dontFlash(['password', 'current_password', 'new_password', 'password_confirmation', 'service_account']);
        // 419: the form belonged to a session that is gone (an old tab, the Back button, a cookie that expired).
        // Say so on the page the person came from, with a fresh form, instead of a bare error page.
        // (Laravel has turned the token mismatch into an HttpException 419 by the time it gets here)
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            $fallback = $request->session()->has(ConsoleClient::SESSION_KEY) ? route('projects.index') : route('login');
            // back to the page the form was on, but never to another site
            $previous = url()->previous($fallback);
            $target = parse_url($previous, PHP_URL_HOST) === $request->getHost() ? $previous : $fallback;

            return redirect()->to($target)->with('status', 'That page had expired. Please try again.');
        });
        // What the server says no to becomes something a person can read, never a stack trace.
        $exceptions->render(function (ConsoleException $e, Request $request) {
            // 401 from a call that needs a session means the session ended; at sign in it only means wrong credentials
            if ($e->status === 401 && $e->errorCode === 'unauthenticated') {
                $request->session()->forget(ConsoleClient::SESSION_KEY);

                return redirect()->route('login')->with('status', 'Your session ended. Sign in again.');
            }
            if ($e->unreachable()) {
                return response()->view('pages.unavailable', [], 503);
            }
            if ($e->status === 404) {
                abort(404);
            }
            if ($e->status === 429) {
                $wait = $e->retryAfter ? ' Try again in '.max(1, (int) ceil($e->retryAfter / 60)).' minute(s).' : ' Try again later.';

                return back()->withInput($request->except('password', 'current_password', 'new_password', 'service_account'))
                    ->withErrors(['form' => 'Too many attempts.'.$wait]);
            }
            if ($e->fields !== []) {
                throw ValidationException::withMessages($e->fields);
            }

            return back()->withInput($request->except('password', 'current_password', 'new_password', 'service_account'))
                ->withErrors([$e->errorCode === 'wrong_password' ? 'password' : 'form' => $e->getMessage()]);
        });
    })->create();
