<?php

namespace Tests\Feature\Auth;

use App\Livewire\Portal\Auth\CpfLogin;
use App\Models\Customer;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class PortalCpfLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_log_in_with_valid_cpf(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'cpf' => '52998224725']);

        TenantContext::set($tenant);

        Livewire::test(CpfLogin::class)
            ->set('cpf', '529.982.247-25')
            ->call('login')
            ->assertRedirect(route('portal.dashboard'));

        $this->assertTrue(Auth::guard('portal')->check());
        $this->assertTrue(Auth::guard('portal')->user()->is($customer));
    }

    public function test_cpf_belonging_to_another_tenant_does_not_authenticate(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        Customer::factory()->create(['tenant_id' => $tenantB->id, 'cpf' => '52998224725']);

        TenantContext::set($tenantA);

        Livewire::test(CpfLogin::class)
            ->set('cpf', '52998224725')
            ->call('login')
            ->assertHasErrors('cpf');

        $this->assertFalse(Auth::guard('portal')->check());
    }

    public function test_unknown_cpf_is_rejected(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);

        Livewire::test(CpfLogin::class)
            ->set('cpf', '11144477735')
            ->call('login')
            ->assertHasErrors('cpf');
    }
}
