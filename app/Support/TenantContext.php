<?php

namespace App\Support;

use App\Models\Tenant;

class TenantContext
{
    protected static bool $crossTenantAllowed = false;

    public static function current(): ?Tenant
    {
        return app()->bound(Tenant::class) ? app(Tenant::class) : null;
    }

    public static function set(Tenant $tenant): void
    {
        app()->instance(Tenant::class, $tenant);
    }

    public static function allowsCrossTenant(): bool
    {
        return static::$crossTenantAllowed;
    }

    /**
     * Explicitly opt out of tenant scoping for the duration of the callback.
     * Used by Dev-tier (Nivel 1) code that needs cross-tenant visibility.
     * Keeping this call explicit (rather than defaulting to cross-tenant
     * visibility whenever no tenant is bound) makes every cross-tenant
     * query grep-able for security review.
     */
    public static function runWithoutTenant(callable $callback): mixed
    {
        $previous = static::$crossTenantAllowed;
        static::$crossTenantAllowed = true;

        try {
            return $callback();
        } finally {
            static::$crossTenantAllowed = $previous;
        }
    }
}
