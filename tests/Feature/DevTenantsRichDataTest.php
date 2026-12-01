<?php

namespace Tests\Feature;

use App\Livewire\Dev\Dashboard;
use App\Livewire\Dev\Tenants\Edit;
use App\Livewire\Dev\Tenants\Index;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DevTenantsRichDataTest extends TestCase
{
    use RefreshDatabase;

    private function tenantWithData(): Tenant
    {
        $tenant = Tenant::factory()->create([
            'business_type' => 'Salão de beleza',
            'trial_ends_at' => now()->addDays(5),
        ]);

        User::factory()->admin($tenant)->create([
            'name' => 'Fernanda Admin',
            'email' => 'fernanda@salaoteste.com',
        ]);

        TenantContext::set($tenant);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'scheduling']);
        Customer::create(['name' => 'Cliente 1', 'cpf' => '11111111111']);
        Customer::create(['name' => 'Cliente 2', 'cpf' => '22222222222']);
        TenantContext::set($tenant); // reset after Customer::create's own scoping

        return $tenant;
    }

    public function test_dev_dashboard_shows_real_cross_tenant_counts(): void
    {
        $tenant = $this->tenantWithData();
        $dev = User::factory()->dev()->create();

        $html = Livewire::actingAs($dev, 'dev')->test(Dashboard::class)->html();

        $this->assertStringContainsString($tenant->name, $html);
        // 2 customers created above must be visible cross-tenant, not zeroed
        // out by the fail-closed BelongsToTenant scope.
        $this->assertMatchesRegularExpression('/Clientes finais.*?<div[^>]*>\s*2\s*<\/div>/s', $html);
    }

    public function test_dev_tenants_index_shows_admin_email_and_customer_count(): void
    {
        $tenant = $this->tenantWithData();
        $dev = User::factory()->dev()->create();

        $html = Livewire::actingAs($dev, 'dev')->test(Index::class)->html();

        $this->assertStringContainsString('fernanda@salaoteste.com', $html);
        $this->assertStringContainsString('Fernanda Admin', $html);
        $this->assertStringContainsString('Salão de beleza', $html);
    }

    public function test_dev_tenant_edit_shows_full_detail_panel(): void
    {
        $tenant = $this->tenantWithData();
        $dev = User::factory()->dev()->create();

        $html = Livewire::actingAs($dev, 'dev')->test(Edit::class, ['tenant' => $tenant])->html();

        $this->assertStringContainsString('fernanda@salaoteste.com', $html);
        $this->assertStringContainsString('Teste grátis', $html);
        $this->assertStringContainsString('Agendamento', $html); // module label
        $this->assertStringContainsString('R$ 49,90', $html); // 1 módulo -> faixa Hub Essencial
    }

    public function test_store_created_by_dev_gets_14_day_trial_and_can_use_admin(): void
    {
        $dev = User::factory()->dev()->create();

        Livewire::actingAs($dev, 'dev')->test(\App\Livewire\Dev\Tenants\Create::class)
            ->set('name', 'Loja Nova Dev')->set('subdomain', 'lojanovadev')->set('planTier', 'standard')
            ->set('adminName', 'Dona Loja')->set('adminEmail', 'dona@lojanovadev.test')->set('adminPassword', 'senha-forte-123')
            ->call('save')->assertHasNoErrors();

        $tenant = \App\Models\Tenant::query()->where('subdomain', 'lojanovadev')->sole();
        $this->assertTrue($tenant->isOnTrial());
        $this->assertSame(14, (int) round(now()->diffInDays($tenant->trial_ends_at)));
        $this->assertTrue($tenant->hasActiveAccess());
    }
}
