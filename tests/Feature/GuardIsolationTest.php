<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class GuardIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_login_does_not_authenticate_other_guards(): void
    {
        $dev = User::factory()->dev()->create();

        Auth::guard('dev')->login($dev);

        $this->assertTrue(Auth::guard('dev')->check());
        $this->assertFalse(Auth::guard('admin')->check());
        $this->assertFalse(Auth::guard('portal')->check());
    }

    public function test_dev_guard_rejects_admin_credentials(): void
    {
        $tenant = Tenant::factory()->create();
        User::factory()->admin($tenant)->create([
            'email' => 'admin@schappo.test',
            'password' => bcrypt('secret123'),
        ]);

        $attempted = Auth::guard('dev')->attempt([
            'email' => 'admin@schappo.test',
            'password' => 'secret123',
        ]);

        $this->assertFalse($attempted, 'The dev guard must never authenticate a type=admin user.');
    }

    public function test_admin_credentials_only_resolve_for_their_own_tenant(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        User::factory()->admin($tenantA)->create([
            'email' => 'admin@tenant-a.test',
            'password' => bcrypt('secret123'),
        ]);

        // No tenant bound == tenant B's context, simulated by binding B.
        TenantContext::set($tenantB);

        $attempted = Auth::guard('admin')->attempt([
            'email' => 'admin@tenant-a.test',
            'password' => 'secret123',
        ]);

        $this->assertFalse($attempted, "An admin's credentials must not resolve on a different tenant's host.");

        TenantContext::set($tenantA);

        $attempted = Auth::guard('admin')->attempt([
            'email' => 'admin@tenant-a.test',
            'password' => 'secret123',
        ]);

        $this->assertTrue($attempted);
    }
}
