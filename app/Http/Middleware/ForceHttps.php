<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Without this, a plain http:// request gets served directly (Cloudflare's
 * Flexible SSL doesn't force the upgrade for this zone) while the app still
 * issues Secure-flagged session/CSRF cookies -- browsers silently discard a
 * Secure cookie received over an insecure connection, so the session never
 * actually persists. Every subsequent request then starts a fresh session
 * with a mismatched CSRF token, failing with 419 every single time.
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isSecure() && ! app()->environment('testing')) {
            return redirect()->to('https://'.$request->getHttpHost().$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
