<?php

namespace Tests\Feature;

use App\Livewire\Admin\Customers\Show as CustomerShow;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cliente de venda avulsa (ex: vendeu e instalou um ar-condicionado) não tem
 * início/fim de contrato -- o checkbox "Venda avulsa" esconde esses campos e
 * força a aba de cobrança pra "Venda avulsa" ao invés de "Parcelas do contrato".
 */
class CustomerOneTimeSaleTest extends TestCase
{
    use RefreshDatabase;

    private function invoicingTenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'invoicing']);

        return $tenant;
    }

    public function test_marking_customer_as_one_time_sale_clears_contract_fields(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create([
            'name' => 'Helena',
            'cpf' => '52998224725',
            'contract_started_at' => now(),
            'contract_ends_at' => now()->addMonths(6),
            'contract_monthly_value' => 150,
        ]);

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->assertSet('isOneTimeSale', false)
            ->set('isOneTimeSale', true)
            ->call('saveDates')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertTrue($customer->is_one_time_sale);
        $this->assertNull($customer->contract_started_at);
        $this->assertNull($customer->contract_ends_at);
        $this->assertNull($customer->contract_monthly_value);
    }

    public function test_unmarking_one_time_sale_allows_setting_contract_fields_again(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Igor', 'cpf' => '11144477735', 'is_one_time_sale' => true]);

        $firstDue = now()->format('Y-m-d');

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->assertSet('isOneTimeSale', true)
            ->set('isOneTimeSale', false)
            ->set('contractStartedAt', $firstDue)
            ->set('contractEndsAt', now()->addMonths(3)->format('Y-m-d'))
            ->set('contractMonthlyValue', '200')
            ->call('saveDates')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertFalse($customer->is_one_time_sale);
        $this->assertSame($firstDue, $customer->contract_started_at->format('Y-m-d'));
        $this->assertEquals(200, (float) $customer->contract_monthly_value);
    }

    public function test_billing_card_defaults_to_avulsa_tab_and_hides_tab_switcher_when_one_time_sale(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Julia', 'cpf' => '93541134780', 'is_one_time_sale' => true]);

        $html = Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])->html();

        $this->assertStringContainsString("chargeTab: 'avulsa'", $html);
        $this->assertStringNotContainsString('>Mensalidades<', $html);
    }

    public function test_billing_card_defaults_to_parcelas_tab_and_shows_tab_switcher_for_contract_customer(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Kaique', 'cpf' => '01234567890']);

        $html = Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])->html();

        $this->assertStringContainsString("chargeTab: 'parcelas'", $html);
        $this->assertStringContainsString('>Mensalidades<', $html);
    }
}
