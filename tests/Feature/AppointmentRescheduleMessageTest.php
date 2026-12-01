<?php

namespace Tests\Feature;

use App\Livewire\Admin\Appointments\Reschedule;
use App\Livewire\Admin\WhatsAppSettings\Edit as WhatsAppSettingsEdit;
use App\Models\Appointment;
use App\Models\Customer;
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
 * The lojista can now see and edit the WhatsApp message sent when they
 * reschedule a customer's appointment -- previously hardcoded in
 * App\Livewire\Admin\Appointments\Reschedule::confirmReschedule, mirroring
 * the appointment-confirmation-message editor (AppointmentConfirmationMessageTest).
 */
class AppointmentRescheduleMessageTest extends TestCase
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

    private function confirmedAppointment(Tenant $tenant): Appointment
    {
        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 40, 'active' => true, 'position' => 0]);
        $professional = Professional::create(['name' => 'Ana', 'working_hours' => Professional::defaultWorkingHours(), 'active' => true, 'position' => 0]);
        $customer = Customer::create(['name' => 'Maria Souza', 'cpf' => '52998224725', 'phone' => '48999998888']);

        return Appointment::create([
            'customer_id' => $customer->id,
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'starts_at' => now()->addDay()->setTime(10, 0),
            'ends_at' => now()->addDay()->setTime(10, 30),
            'status' => 'confirmed',
        ]);
    }

    public function test_default_reschedule_message_is_used_when_tenant_has_not_customized_it(): void
    {
        Log::spy();

        $tenant = $this->schedulingTenant();
        TenantContext::set($tenant);
        $appointment = $this->confirmedAppointment($tenant);
        $newStart = now()->addDays(3)->setTime(11, 0);

        Livewire::test(Reschedule::class, ['appointment' => $appointment])
            ->call('confirmReschedule', $newStart->toDateTimeString());

        Log::shouldHaveReceived('info')->withArgs(function ($text, $context) {
            return str_contains($context['message'], ', Maria! Tudo bem? Aqui é o Léo')
                && str_contains($context['message'], 'precisamos remarcar seu horário de *Corte*')
                && str_contains($context['message'], 'Desculpa o transtorno');
        })->once();
    }

    public function test_custom_reschedule_message_template_is_used_when_set(): void
    {
        Log::spy();

        $tenant = $this->schedulingTenant();
        $tenant->update(['appointment_reschedule_message' => 'Oi {nome}, seu {servico} mudou pra {data} às {hora}. Link: {link}']);
        TenantContext::set($tenant);
        $appointment = $this->confirmedAppointment($tenant);
        $newStart = now()->addDays(3)->setTime(11, 0);

        Livewire::test(Reschedule::class, ['appointment' => $appointment])
            ->call('confirmReschedule', $newStart->toDateTimeString());

        Log::shouldHaveReceived('info')->withArgs(function ($text, $context) {
            return str_contains($context['message'], 'Oi Maria, seu Corte mudou pra')
                && str_contains($context['message'], 'Link: http');
        })->once();
    }

    public function test_admin_can_preview_and_save_a_custom_reschedule_message(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $test = Livewire::actingAs($admin, 'admin')->test(WhatsAppSettingsEdit::class);

        $test->assertSet('appointmentRescheduleMessage', Tenant::defaultAppointmentRescheduleMessage())
            ->set('appointmentRescheduleMessage', 'Olá {nome}, remarcamos pra {data}!')
            ->assertSee('Olá Maria, remarcamos pra')
            ->call('saveRescheduleMessage')
            ->assertHasNoErrors();

        $this->assertSame('Olá {nome}, remarcamos pra {data}!', $tenant->fresh()->appointment_reschedule_message);
    }

    public function test_admin_can_reset_reschedule_message_to_the_default(): void
    {
        $tenant = $this->schedulingTenant();
        $tenant->update(['appointment_reschedule_message' => 'Mensagem customizada']);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(WhatsAppSettingsEdit::class)
            ->assertSet('appointmentRescheduleMessage', 'Mensagem customizada')
            ->call('resetRescheduleMessage')
            ->assertSet('appointmentRescheduleMessage', Tenant::defaultAppointmentRescheduleMessage());

        $this->assertNull($tenant->fresh()->appointment_reschedule_message);
    }

    public function test_reschedule_message_editor_is_hidden_without_the_scheduling_module(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(WhatsAppSettingsEdit::class)
            ->assertDontSee('Mensagem de remarcação de agendamento');
    }
}
