<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Belt-and-suspenders defense against IDOR on tenant-owned resources reached
 * via route-model-binding. The TenantScope global scope already constrains
 * these lookups (so this should never actually trigger in normal operation)
 * -- this exists so a bug in the scope (e.g. an accidental
 * withoutGlobalScope) turns into a hard 404 instead of a silent cross-tenant
 * data leak.
 */
class EnsureAdminBelongsToTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = TenantContext::current();

        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof Model
                && array_key_exists('tenant_id', $parameter->getAttributes())
                && (int) $parameter->getAttribute('tenant_id') !== $tenant?->id) {
                abort(404);
            }
        }

        return $next($request);
    }
}
