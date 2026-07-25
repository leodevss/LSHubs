<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates the Admin panel only -- a lapsed trial/subscription never touches
 * the public Hub or the client portal (Nivel 3), so the lojista's own
 * customers are never penalized for a payment they have nothing to do with.
 */
class EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = TenantContext::current();

        if ($tenant && ! $tenant->hasActiveAccess() && ! $request->routeIs('admin.profile.*')) {
            return redirect()->route('admin.profile.edit');
        }

        return $next($request);
    }
}
