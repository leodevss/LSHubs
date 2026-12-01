<?php

namespace Tests\Feature;

use App\Livewire\Admin\WhatsAppSettings\Edit as WhatsAppSettingsEdit;
use App\Livewire\Portal\Scheduling\Index as SchedulingIndex;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The lojista can now see and edit the WhatsApp message sent when a
 * customer books an appointment -- previously hardcoded, invisible, and
 * un-editable (App\Livewire\Portal\Scheduling\Index::finalizeBooking).
 */
class AppointmentConfirmationMessageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['*/instance/connectionState/*' => Http::response(['instance' => ['state' => 'close']], 200)]);
    }

    private function schedulingTenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'scheduling']);

        return $tenant;
    }

    private function firstAvailableSlot($test): string
    {
        $slotsByDate = $test->viewData('slotsByDate');
        $firstDate = array_key_first($slotsByDate);

        return $slotsByDate[$firstDate][0]['starts_at']->toDateTimeString();
    }

    public function test_default_message_is_used_when_tenant_has_not_customized_it(): void
    {
        Log::spy();

        $tenant = $this->schedulingTenant();
        TenantContext::set($tenant);

        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 40, 'active' => true, 'position' => 0]);
        $professional = Professional::create(['name' => 'Ana', 'working_hours' => Professional::defaultWorkingHours(), 'active' => true, 'position' => 0]);

        $test = Livewire::test(SchedulingIndex::class)
            ->call('selectService', $service->id)
            ->call('selectProfessional', $professional->id);

        $slot = $this->firstAvailableSlot($test);

        $test->call('book', $slot)
            ->set('identifyName', 'Maria')
            ->set('identifyLastName', 'Souza')
            ->set('identifyPhone', '48999998888')
            ->set('identifyCpf', '12345678909')
            ->call('confirmIdentity');

        Log::shouldHaveReceived('info')->withArgs(function ($text, $context) {
            return str_contains($context['message'], ', Maria! Tudo bem? Aqui é o Léo, assistente virtual da')
                && str_contains($context['message'], 'Seu horário está confirmado: *Corte* com Ana')
                && str_contains($context['message'], 'Até lá!');
        })->once();
    }

    public function test_custom_message_template_is_used_when_set(): void
    {
        Log::spy();

        $tenant = $this->schedulingTenant();
        $tenant->update(['appointment_confirmation_message' => 'Oi {nome}! Confirmado: {servico} às {hora} do dia {data}, com {profissional}.']);
        TenantContext::set($tenant);

        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 40, 'active' => true, 'position' => 0]);
        $professional = Professional::create(['name' => 'Ana', 'working_hours' => Professional::defaultWorkingHours(), 'active' => true, 'position' => 0]);

        $test = Livewire::test(SchedulingIndex::class)
            ->call('selectService', $service->id)
            ->call('selectProfessional', $professional->id);

        $slot = $this->firstAvailableSlot($test);

        $test->call('book', $slot)
            ->set('identifyName', 'Maria')
            ->set('identifyLastName', 'Souza')
            ->set('identifyPhone', '48999998888')
            ->set('identifyCpf', '12345678909')
            ->call('confirmIdentity');

        Log::shouldHaveReceived('info')->withArgs(function ($text, $context) {
            return str_contains($context['message'], 'Oi Maria! Confirmado: Corte às')
                && str_contains($context['message'], 'com Ana.');
        })->once();
    }

    public function test_admin_can_preview_and_save_a_custom_message(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $test = Livewire::actingAs($admin, 'admin')->test(WhatsAppSettingsEdit::class);

        $test->assertSet('appointmentConfirmationMessage', Tenant::defaultAppointmentConfirmationMessage())
            ->set('appointmentConfirmationMessage', 'Olá {nome}, combinado pra {data}!')
            ->assertSee('Olá Maria, combinado pra')
            ->call('saveAppointmentMessage')
            ->assertHasNoErrors();

        $this->assertSame('Olá {nome}, combinado pra {data}!', $tenant->fresh()->appointment_confirmation_message);
    }

    public function test_admin_can_reset_to_the_default_message(): void
    {
        $tenant = $this->schedulingTenant();
        $tenant->update(['appointment_confirmation_message' => 'Mensagem customizada']);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(WhatsAppSettingsEdit::class)
            ->assertSet('appointmentConfirmationMessage', 'Mensagem customizada')
            ->call('resetAppointmentMessage')
            ->assertSet('appointmentConfirmationMessage', Tenant::defaultAppointmentConfirmationMessage());

        $this->assertNull($tenant->fresh()->appointment_confirmation_message);
    }

    public function test_message_editor_is_hidden_without_the_scheduling_module(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(WhatsAppSettingsEdit::class)
            ->assertSet('hasScheduling', false)
            ->assertDontSee('Mensagem de confirmação de agendamento');
    }
}
