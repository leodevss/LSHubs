<?php

namespace Tests\Feature;

use App\Livewire\Public\Signup;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Duas faixas reais de preço: sem nenhum módulo ligado (Hub Simples,
 * config('modules.hub_simple_price')) e com qualquer módulo (Hub Completo,
 * config('modules.base_price') fixo -- não é mais soma por módulo).
 *
 * Leituras de $tenant->modules/monthlyPrice() aqui rodam dentro de
 * TenantContext::runWithoutTenant() porque TenantModule usa BelongsToTenant
 * (escopo fail-closed): sem tenant "atual" setado, a query global scope
 * esconde as linhas mesmo elas existindo -- não é um bug da feature nova.
 */
class SignupPricingTierTest extends TestCase
{
    use RefreshDatabase;

    public function test_choosing_the_simple_plan_skips_business_and_module_steps(): void
    {
        Livewire::test(Signup::class)
            ->set('name', 'Minha Empresa')
            ->set('subdomain', 'minhaempresa')
            ->call('goToStep2')
            ->assertSet('step', 2)
            ->call('selectPlanSimple')
            ->assertSet('step', 5)
            ->assertSet('planTier', 'simple')
            ->assertSet('selectedModules', [])
            ->assertSet('businessVertical', null);
    }

    public function test_simple_plan_creates_tenant_with_no_modules_at_the_hub_simple_price(): void
    {
        Livewire::test(Signup::class)
            ->set('name', 'Minha Empresa')
            ->set('subdomain', 'minhaempresa')
            ->call('goToStep2')
            ->call('selectPlanSimple')
            ->set('adminName', 'Ana Souza')
            ->set('adminEmail', 'ana@example.com')
            ->set('adminPassword', 'password123')
            ->call('save');

        TenantContext::runWithoutTenant(function () {
            $tenant = Tenant::where('subdomain', 'minhaempresa')->firstOrFail();

            $this->assertCount(0, $tenant->modules);
            $this->assertSame(9.99, $tenant->monthlyPrice());
        });
    }

    public function test_choosing_the_full_plan_goes_through_business_and_module_steps(): void
    {
        Livewire::test(Signup::class)
            ->set('name', 'Salão Exemplo')
            ->set('subdomain', 'salaoexemplo')
            ->call('goToStep2')
            ->call('selectPlanFull')
            ->assertSet('step', 3)
            ->call('selectVertical', 'salao_beleza')
            ->assertSet('step', 4)
            ->assertSet('selectedModules', ['scheduling'])
            ->call('goToAccessStep')
            ->assertSet('step', 5);
    }

    public function test_price_follows_how_many_modules_are_on(): void
    {
        // Um módulo só (Agendamento) -- salao_beleza.
        Livewire::test(Signup::class)
            ->set('name', 'Salão Exemplo')
            ->set('subdomain', 'salaoexemplo')
            ->call('goToStep2')
            ->call('selectPlanFull')
            ->call('selectVertical', 'salao_beleza')
            ->call('goToAccessStep')
            ->set('adminName', 'Ana Souza')
            ->set('adminEmail', 'ana@example.com')
            ->set('adminPassword', 'password123')
            ->call('save');

        // Três módulos -- clinica.
        Livewire::test(Signup::class)
            ->set('name', 'Clínica Exemplo')
            ->set('subdomain', 'clinicaexemplo')
            ->call('goToStep2')
            ->call('selectPlanFull')
            ->call('selectVertical', 'clinica')
            ->call('goToAccessStep')
            ->set('adminName', 'Bruno Lima')
            ->set('adminEmail', 'bruno@example.com')
            ->set('adminPassword', 'password123')
            ->call('save');

        TenantContext::runWithoutTenant(function () {
            $salao = Tenant::where('subdomain', 'salaoexemplo')->firstOrFail();
            $clinica = Tenant::where('subdomain', 'clinicaexemplo')->firstOrFail();

            $this->assertCount(1, $salao->modules);
            $this->assertCount(3, $clinica->modules);
            $this->assertSame(49.90, $salao->monthlyPrice());   // 1 módulo -> Essencial
            $this->assertSame('Hub Essencial', $salao->planName());
            $this->assertSame(129.90, $clinica->monthlyPrice()); // 3 módulos -> Completo
            $this->assertSame(1299.0, $clinica->yearlyPrice());  // anual = 10 meses
        });
    }

    public function test_essential_plan_picks_exactly_one_module(): void
    {
        Livewire::test(Signup::class)
            ->set('name', 'Pet Exemplo')->set('subdomain', 'petexemplo')
            ->call('goToStep2')
            ->call('selectPlanEssential')
            ->assertSet('step', 4)
            ->assertSee('Qual módulo você quer?')
            ->call('goToAccessStep')
            ->assertHasErrors('selectedModules')
            ->call('chooseOnlyModule', 'scheduling')
            ->call('chooseOnlyModule', 'catalog')
            ->assertSet('selectedModules', ['catalog'])
            ->call('goToAccessStep')
            ->assertSet('step', 5)
            ->assertSee('Hub Essencial')
            ->set('adminName', 'Paula')->set('adminEmail', 'paula@example.com')->set('adminPassword', 'password123')
            ->call('save');

        TenantContext::runWithoutTenant(function () {
            $tenant = Tenant::where('subdomain', 'petexemplo')->firstOrFail();
            $this->assertSame(['catalog'], $tenant->modules->pluck('module_key')->all());
            $this->assertSame(49.90, $tenant->monthlyPrice());
        });
    }
}
