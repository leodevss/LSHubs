<?php

namespace Tests\Feature;

use App\Livewire\Admin\DomainSettings\Edit as DomainSettingsEdit;
use App\Livewire\Dev\Tenants\Edit as DevTenantsEdit;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_plan_tenant_sees_the_premium_upsell_instead_of_the_form(): void
    {
        $tenant = Tenant::factory()->create(['plan_tier' => 'standard', 'trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $html = Livewire::actingAs($admin, 'admin')->test(DomainSettingsEdit::class)->html();

        $this->assertStringContainsString('Recurso do plano Premium', $html);
        $this->assertStringNotContainsString('wire:model="customDomain"', $html);
    }

    public function test_premium_tenant_can_save_a_lowercased_domain_and_it_starts_unverified(): void
    {
        $tenant = Tenant::factory()->create(['plan_tier' => 'premium', 'trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(DomainSettingsEdit::class)
            ->set('customDomain', 'MinhaLoja.com.br')
            ->call('save')
            ->assertHasNoErrors();

        $tenant->refresh();
        $this->assertSame('minhaloja.com.br', $tenant->custom_domain);
        $this->assertNull($tenant->custom_domain_verified_at);
        $this->assertFalse($tenant->hasVerifiedCustomDomain());
    }

    public function test_save_rejects_a_domain_already_used_by_another_tenant(): void
    {
        Tenant::factory()->create(['custom_domain' => 'jatomado.com.br']);
        $tenant = Tenant::factory()->create(['plan_tier' => 'premium', 'trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(DomainSettingsEdit::class)
            ->set('customDomain', 'jatomado.com.br')
            ->call('save')
            ->assertHasErrors('customDomain');

        $this->assertNull($tenant->fresh()->custom_domain);
    }

    public function test_save_rejects_the_platforms_own_base_domain(): void
    {
        $tenant = Tenant::factory()->create(['plan_tier' => 'premium', 'trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(DomainSettingsEdit::class)
            ->set('customDomain', config('ardesk.base_domain'))
            ->call('save')
            ->assertHasErrors('customDomain');
    }

    public function test_verificar_reports_no_dns_record_for_a_domain_that_does_not_exist(): void
    {
        $tenant = Tenant::factory()->create([
            'plan_tier' => 'premium',
            'trial_ends_at' => now()->addDays(7),
            'custom_domain' => 'este-dominio-nao-existe-zzqx123456789.com.br',
        ]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(DomainSettingsEdit::class)
            ->call('verificar')
            ->assertSet('verificationError', fn (?string $message) => str_contains($message, 'Não encontramos nenhum registro A'));

        $this->assertNull($tenant->fresh()->custom_domain_verified_at);
    }

    public function test_verificar_reports_mismatch_when_domain_points_elsewhere(): void
    {
        // lshubs.com fica atrás da Cloudflare, não aponta direto pro IP
        // configurado em ardesk.server_ip -- exercita o branch de "aponta
        // pro lugar errado" com um domínio real e estável.
        $tenant = Tenant::factory()->create([
            'plan_tier' => 'premium',
            'trial_ends_at' => now()->addDays(7),
            'custom_domain' => 'lshubs.com',
        ]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(DomainSettingsEdit::class)
            ->call('verificar')
            ->assertSet('verificationError', fn (?string $message) => str_contains($message, 'não aponta pro IP correto'));

        $this->assertNull($tenant->fresh()->custom_domain_verified_at);
    }

    public function test_remover_clears_domain_and_verification(): void
    {
        $tenant = Tenant::factory()->create([
            'plan_tier' => 'premium',
            'trial_ends_at' => now()->addDays(7),
            'custom_domain' => 'minhaloja.com.br',
            'custom_domain_verified_at' => now(),
        ]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(DomainSettingsEdit::class)->call('remover');

        $tenant->refresh();
        $this->assertNull($tenant->custom_domain);
        $this->assertNull($tenant->custom_domain_verified_at);
    }

    public function test_dev_can_manually_toggle_domain_verification(): void
    {
        $tenant = Tenant::factory()->create(['custom_domain' => 'minhaloja.com.br']);
        $dev = User::factory()->dev()->create();

        Livewire::actingAs($dev, 'dev')->test(DevTenantsEdit::class, ['tenant' => $tenant])
            ->call('alternarVerificacaoDominio');

        $this->assertNotNull($tenant->fresh()->custom_domain_verified_at);

        Livewire::actingAs($dev, 'dev')->test(DevTenantsEdit::class, ['tenant' => $tenant])
            ->call('alternarVerificacaoDominio');

        $this->assertNull($tenant->fresh()->custom_domain_verified_at);
    }

    public function test_resolve_tenant_middleware_routes_a_verified_custom_domain_to_the_right_tenant(): void
    {
        $tenant = Tenant::factory()->create([
            'subdomain' => 'lojaverificada',
            'custom_domain' => 'minhaloja.com.br',
            'custom_domain_verified_at' => now(),
            'trial_ends_at' => now()->addDays(7),
        ]);

        $response = $this->get('http://minhaloja.com.br/');

        $response->assertOk();
        $response->assertSee($tenant->name);
    }

    public function test_resolve_tenant_middleware_404s_an_unverified_custom_domain(): void
    {
        Tenant::factory()->create([
            'subdomain' => 'lojanaoverificada',
            'custom_domain' => 'aindanaoverificado.com.br',
            'custom_domain_verified_at' => null,
        ]);

        $this->get('http://aindanaoverificado.com.br/')->assertNotFound();
    }
}
