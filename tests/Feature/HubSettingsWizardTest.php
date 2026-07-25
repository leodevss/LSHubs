<?php

namespace Tests\Feature;

use App\Models\HubLink;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HubSettingsWizardTest extends TestCase
{
    use RefreshDatabase;

    private function schedulingTenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'scheduling']);

        TenantContext::set($tenant);
        HubLink::create(['type' => 'scheduling', 'enabled' => true, 'position' => 0]);
        HubLink::create(['type' => 'client_area', 'enabled' => true, 'position' => 1]);

        return $tenant;
    }

    public function test_wizard_advances_through_all_four_steps_and_persists_each_section(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $test = Livewire::actingAs($admin, 'admin')
            ->test(\App\Livewire\Admin\HubSettings\Edit::class);

        $test->assertSet('step', 1)
            ->set('tenantName', 'Salão Renovado')
            ->call('saveIdentity')
            ->assertSet('step', 2)
            ->assertHasNoErrors();

        $this->assertSame('Salão Renovado', $tenant->fresh()->name);

        $test->set('googleMapsUrl', '')
            ->set('whatsappNumber', '48999998888')
            ->call('saveContact')
            ->assertSet('step', 3)
            ->assertHasNoErrors();

        $this->assertSame('48999998888', $tenant->fresh()->whatsapp_sender_number);

        $test->call('saveLinks')->assertSet('step', 4);
    }

    public function test_built_in_link_label_and_description_are_editable_and_shown_on_public_hub(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $schedulingIndex = collect(Livewire::actingAs($admin, 'admin')
            ->test(\App\Livewire\Admin\HubSettings\Edit::class)
            ->get('links'))->search(fn ($link) => $link['type'] === 'scheduling');

        Livewire::actingAs($admin, 'admin')
            ->test(\App\Livewire\Admin\HubSettings\Edit::class)
            ->set("links.{$schedulingIndex}.label", 'Marque seu horário')
            ->set("links.{$schedulingIndex}.description", 'Corte, barba e sobrancelha')
            ->call('saveLinks');

        $link = HubLink::where('type', 'scheduling')->first();
        $this->assertSame('Marque seu horário', $link->label);
        $this->assertSame('Corte, barba e sobrancelha', $link->description);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");
        $response->assertOk();
        $response->assertSee('Marque seu horário');
        $response->assertSee('Corte, barba e sobrancelha');
        $response->assertDontSee('Nossos serviços');
    }

    public function test_client_area_keeps_adaptive_description_when_left_blank(): void
    {
        $tenant = $this->schedulingTenant();

        // scheduling-only tenant (no invoicing) -> Portal\Hub's computed
        // fallback should be the scheduling-flavoured sentence, since the
        // lojista never typed a custom description for client_area.
        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");

        $response->assertOk();
        $response->assertSee('Veja seus agendamentos e seu histórico');
    }

    public function test_service_description_is_editable_and_shown_on_public_scheduling_page(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        \App\Models\Professional::create([
            'name' => 'Ana',
            'working_hours' => \App\Models\Professional::defaultWorkingHours(),
            'active' => true,
            'position' => 1,
        ]);

        Livewire::actingAs($admin, 'admin')
            ->test(\App\Livewire\Admin\Services\Index::class)
            ->set('newName', 'Corte de cabelo')
            ->set('newDescription', 'Lavagem, corte e finalização inclusos')
            ->set('newDuration', '30')
            ->call('addService');

        $service = Service::where('name', 'Corte de cabelo')->first();
        $this->assertSame('Lavagem, corte e finalização inclusos', $service->description);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/agendamento");
        $response->assertOk();
        $response->assertSee('Corte de cabelo');
        $response->assertSee('Lavagem, corte e finalização inclusos');
    }
}
