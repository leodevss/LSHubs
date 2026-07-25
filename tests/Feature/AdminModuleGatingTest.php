<?php

namespace Tests\Feature;

use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModuleGatingTest extends TestCase
{
    use RefreshDatabase;

    private function tenantWithModules(array $modules): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);

        foreach ($modules as $module) {
            TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => $module]);
        }

        return $tenant;
    }

    public function test_scheduling_only_tenant_sees_only_scheduling_nav_items(): void
    {
        $tenant = $this->tenantWithModules(['scheduling']);
        $admin = User::factory()->admin($tenant)->create();

        $response = $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin");

        $response->assertOk();
        $response->assertSee('Agendamentos');
        $response->assertSee('Profissionais');
        $response->assertDontSee("http://{$tenant->subdomain}.ardesk.test/admin/service-orders", false);
        $response->assertDontSee("http://{$tenant->subdomain}.ardesk.test/admin/quotes", false);
        $response->assertDontSee("http://{$tenant->subdomain}.ardesk.test/admin/invoices", false);
        $response->assertDontSee("http://{$tenant->subdomain}.ardesk.test/admin/asaas", false);
    }

    public function test_invoicing_and_service_orders_tenant_sees_only_those_nav_items(): void
    {
        $tenant = $this->tenantWithModules(['invoicing', 'service_orders']);
        $admin = User::factory()->admin($tenant)->create();

        $response = $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin");

        $response->assertOk();
        $response->assertSee("http://{$tenant->subdomain}.ardesk.test/admin/service-orders", false);
        $response->assertSee("http://{$tenant->subdomain}.ardesk.test/admin/quotes", false);
        $response->assertSee("http://{$tenant->subdomain}.ardesk.test/admin/invoices", false);
        $response->assertSee("http://{$tenant->subdomain}.ardesk.test/admin/asaas", false);
        $response->assertDontSee("http://{$tenant->subdomain}.ardesk.test/admin/agendamentos", false);
        $response->assertDontSee("http://{$tenant->subdomain}.ardesk.test/admin/profissionais", false);
    }

    public function test_scheduling_only_tenant_cannot_open_invoices_directly(): void
    {
        $tenant = $this->tenantWithModules(['scheduling']);
        $admin = User::factory()->admin($tenant)->create();

        $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/invoices")
            ->assertNotFound();

        $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/service-orders")
            ->assertNotFound();
    }

    public function test_invoicing_tenant_cannot_open_appointments_directly(): void
    {
        $tenant = $this->tenantWithModules(['invoicing']);
        $admin = User::factory()->admin($tenant)->create();

        $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/agendamentos")
            ->assertNotFound();
    }

    public function test_appointments_page_can_be_filtered_by_professional(): void
    {
        $tenant = $this->tenantWithModules(['scheduling']);
        $admin = User::factory()->admin($tenant)->create();

        \App\Support\TenantContext::set($tenant);
        $ana = Professional::create(['name' => 'Ana', 'working_hours' => Professional::defaultWorkingHours(), 'active' => true, 'position' => 1]);
        $bruno = Professional::create(['name' => 'Bruno', 'working_hours' => Professional::defaultWorkingHours(), 'active' => true, 'position' => 2]);

        $response = $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/agendamentos");

        $response->assertOk();
        $response->assertSee('Ana');
        $response->assertSee('Bruno');
        $response->assertSee('Todos');
    }
}
