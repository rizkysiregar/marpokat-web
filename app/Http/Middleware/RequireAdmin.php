<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The server decides who is an administrator; this only hides the pages. It refuses every call anyway. */
class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(($request->attributes->get('account')['is_platform_admin'] ?? false) === true, 403);

        return $next($request);
    }
}
