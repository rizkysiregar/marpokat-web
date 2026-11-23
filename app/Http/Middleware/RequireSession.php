<?php

namespace App\Http\Middleware;

use App\Services\Console\ConsoleClient;
use App\Services\Console\ConsoleException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A signed-in visitor. The session token is asked about on every request, so a session that was ended elsewhere (sign
 * out on another device, a password change, an administrator) stops working at once.
 */
class RequireSession
{
    public function __construct(private readonly ConsoleClient $console) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has(ConsoleClient::SESSION_KEY)) {
            return redirect()->guest(route('login'));
        }

        try {
            $account = $this->console->me();
        } catch (ConsoleException $e) {
            if ($e->status === 401) {
                $request->session()->forget(ConsoleClient::SESSION_KEY);

                return redirect()->guest(route('login'))->with('status', 'Your session ended. Sign in again.');
            }
            throw $e;
        }

        $request->attributes->set('account', $account);
        view()->share('account', $account);

        return $next($request);
    }
}
