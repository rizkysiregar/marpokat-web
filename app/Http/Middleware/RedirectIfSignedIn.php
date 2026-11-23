<?php

namespace App\Http\Middleware;

use App\Services\Console\ConsoleClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfSignedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has(ConsoleClient::SESSION_KEY)) {
            return redirect()->route('projects.index');
        }

        return $next($request);
    }
}
