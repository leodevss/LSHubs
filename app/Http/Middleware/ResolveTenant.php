<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $baseDomain = config('ardesk.base_domain');

        // This middleware is also attached to Livewire's shared /livewire/update
        // endpoint (see AppServiceProvider::boot()), because that endpoint is a
        // separate request from the page load and otherwise carries no tenant
        // context at all -- silently breaking every wire:click/wire:submit
        // action on tenant pages. That endpoint is shared by the Dev tier and
        // the bare base domain (marketing site + Public\Signup) too, so
        // requests from either must pass through untouched rather than 404 on
        // a "tenant" lookup that was never supposed to happen for them.
        if ($host === config('ardesk.dev_subdomain').'.'.$baseDomain || $host === $baseDomain) {
            return $next($request);
        }

        $tenant = str_ends_with($host, ".{$baseDomain}")
            ? Tenant::query()->where('subdomain', Str::beforeLast($host, ".{$baseDomain}"))->first()
            : Tenant::query()->where('custom_domain', $host)
                ->whereNotNull('custom_domain_verified_at')
                ->first();

        abort_unless($tenant, 404);
        abort_if($tenant->status === 'suspended', 403, 'Conta suspensa por falta de pagamento.');

        TenantContext::set($tenant);

        return $next($request);
    }
}
