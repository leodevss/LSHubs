<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantLifetimeAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_lifetime_tenant_has_access_without_trial_or_subscription_dates(): void
    {
        $tenant = Tenant::factory()->create([
            'lifetime_access' => true,
            'trial_ends_at' => null,
            'subscription_active_until' => null,
        ]);

        $this->assertTrue($tenant->isLifetime());
        $this->assertTrue($tenant->hasActiveAccess());
        $this->assertFalse($tenant->isOnTrial());
    }

    public function test_regular_tenant_with_expired_dates_has_no_access(): void
    {
        $tenant = Tenant::factory()->create([
            'trial_ends_at' => now()->subDay(),
            'subscription_active_until' => now()->subDay(),
        ]);

        $this->assertFalse($tenant->isLifetime());
        $this->assertFalse($tenant->hasActiveAccess());
    }
}
