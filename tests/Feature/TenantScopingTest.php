<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantScopingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_lookup_never_crosses_tenants_even_with_shared_cpf(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $sharedCpf = '52998224725';

        $customerA = Customer::factory()->create(['tenant_id' => $tenantA->id, 'cpf' => $sharedCpf]);
        Customer::factory()->create(['tenant_id' => $tenantB->id, 'cpf' => $sharedCpf]);

        TenantContext::set($tenantA);

        $found = Customer::query()->where('cpf', $sharedCpf)->first();

        $this->assertTrue($found->is($customerA));
    }

    public function test_scoped_query_only_returns_current_tenant_rows(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        Customer::factory()->count(3)->create(['tenant_id' => $tenantA->id]);
        Customer::factory()->count(5)->create(['tenant_id' => $tenantB->id]);

        TenantContext::set($tenantA);

        $this->assertSame(3, Customer::query()->count());
    }

    public function test_query_fails_closed_with_no_tenant_bound_and_no_bypass(): void
    {
        $tenant = Tenant::factory()->create();
        Customer::factory()->count(3)->create(['tenant_id' => $tenant->id]);

        // No TenantContext::set() call -- simulates a bug or a console
        // command that forgot to bind a tenant. This must NOT leak all
        // tenants' rows.
        $this->assertSame(0, Customer::query()->count());
    }

    public function test_dev_tier_bypass_sees_all_tenants(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        Customer::factory()->count(3)->create(['tenant_id' => $tenantA->id]);
        Customer::factory()->count(5)->create(['tenant_id' => $tenantB->id]);

        $count = TenantContext::runWithoutTenant(fn () => Customer::query()->count());

        $this->assertSame(8, $count);
    }
}
