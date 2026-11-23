<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Scripts and styles come from this site only; nothing inline. Vite's dev server is allowed only in development.
        $dev = app()->environment('local') ? ' http://localhost:5173 ws://localhost:5173' : '';
        // Cloudflare Turnstile (sign up, password reset) loads a script and a frame from its own origin, and nothing else
        $turnstile = app(\App\Services\Turnstile::class)->enabled() ? ' https://challenges.cloudflare.com' : '';
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self'".$dev.$turnstile,
            "style-src 'self'".$dev,
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'".$dev.$turnstile,
            $turnstile !== '' ? "frame-src".$turnstile : "frame-src 'none'",
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        return $response;
    }
}
