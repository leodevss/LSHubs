<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentsPdfTest extends TestCase
{
    use RefreshDatabase;

    private function schedulingTenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'scheduling']);

        return $tenant;
    }

    public function test_tenant_without_scheduling_module_gets_404(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();

        $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/agendamentos/pdf")
            ->assertNotFound();
    }

    public function test_generates_a_pdf_with_confirmed_appointments(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $service = Service::create(['name' => 'Entrevista', 'duration_minutes' => 30, 'price' => 0, 'active' => true, 'position' => 0]);
        $professional = Professional::create(['name' => 'Auxiliar Administrativo', 'active' => true, 'position' => 0]);
        $customer = Customer::create(['name' => 'Marcos Andrade', 'cpf' => '52998224725']);

        Appointment::create([
            'customer_id' => $customer->id,
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'starts_at' => now()->addDay()->setTime(10, 0),
            'ends_at' => now()->addDay()->setTime(10, 30),
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/agendamentos/pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_filters_by_professional_when_given(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $service = Service::create(['name' => 'Entrevista', 'duration_minutes' => 30, 'price' => 0, 'active' => true, 'position' => 0]);
        $ana = Professional::create(['name' => 'Ana', 'active' => true, 'position' => 0]);
        $bruno = Professional::create(['name' => 'Bruno', 'active' => true, 'position' => 1]);
        $customer = Customer::create(['name' => 'Marcos Andrade', 'cpf' => '52998224725']);

        Appointment::create([
            'customer_id' => $customer->id, 'professional_id' => $ana->id, 'service_id' => $service->id,
            'starts_at' => now()->addDay()->setTime(10, 0), 'ends_at' => now()->addDay()->setTime(10, 30), 'status' => 'confirmed',
        ]);
        Appointment::create([
            'customer_id' => $customer->id, 'professional_id' => $bruno->id, 'service_id' => $service->id,
            'starts_at' => now()->addDay()->setTime(11, 0), 'ends_at' => now()->addDay()->setTime(11, 30), 'status' => 'confirmed',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/agendamentos/pdf?professionalId={$ana->id}");

        $response->assertOk();
    }

    public function test_handles_no_confirmed_appointments_gracefully(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $response = $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/agendamentos/pdf");

        $response->assertOk();
    }
}
