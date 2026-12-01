<?php

namespace Tests\Feature;

use App\Livewire\Admin\Appointments\Create as AppointmentsCreate;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Lets the lojista register an appointment that was actually booked outside
 * the app (WhatsApp chat, phone call) -- before this, only self-service
 * bookings from Portal\Scheduling ever made it onto the calendar.
 */
class AdminAppointmentCreateTest extends TestCase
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

    private function fullWeekWorkingHours(): array
    {
        return collect(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])
            ->mapWithKeys(fn ($day) => [$day => ['open' => '09:00', 'close' => '18:00', 'break_start' => null, 'break_end' => null]])
            ->all();
    }

    private function firstAvailableSlot($test): string
    {
        $slotsByDate = $test->viewData('slotsByDate');
        $firstDate = array_key_first($slotsByDate);

        return $slotsByDate[$firstDate][0]['starts_at']->toDateTimeString();
    }

    public function test_admin_can_create_an_appointment_for_an_existing_customer(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 40, 'active' => true, 'position' => 0]);
        $professional = Professional::create(['name' => 'Ana', 'working_hours' => $this->fullWeekWorkingHours(), 'active' => true, 'position' => 0]);
        $customer = Customer::create(['name' => 'Marcos Andrade', 'cpf' => '52998224725', 'phone' => '48999112233']);

        $test = Livewire::actingAs($admin, 'admin')
            ->test(AppointmentsCreate::class)
            ->set('selectedServiceId', $service->id)
            ->set('selectedProfessionalId', $professional->id);

        $slot = $this->firstAvailableSlot($test);

        $test->call('selectSlot', $slot)
            ->set('customerCpf', '529.982.247-25')
            ->call('searchCustomer')
            ->assertSet('customer.id', $customer->id)
            ->call('save')
            ->assertHasNoErrors();

        $appointment = Appointment::first();
        $this->assertNotNull($appointment);
        $this->assertSame($customer->id, $appointment->customer_id);
        $this->assertSame($service->id, $appointment->service_id);
        $this->assertSame($professional->id, $appointment->professional_id);
        $this->assertSame('confirmed', $appointment->status);
        $this->assertSame(1, Customer::count(), 'Should reuse the existing customer, not create a duplicate.');
    }

    public function test_admin_can_create_an_appointment_for_a_brand_new_customer(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 40, 'active' => true, 'position' => 0]);
        $professional = Professional::create(['name' => 'Ana', 'working_hours' => $this->fullWeekWorkingHours(), 'active' => true, 'position' => 0]);

        $test = Livewire::actingAs($admin, 'admin')
            ->test(AppointmentsCreate::class)
            ->set('selectedServiceId', $service->id)
            ->set('selectedProfessionalId', $professional->id);

        $slot = $this->firstAvailableSlot($test);

        $test->call('selectSlot', $slot)
            ->set('customerCpf', '11144477735')
            ->call('searchCustomer')
            ->assertSet('customer', null)
            ->assertSet('customerSearched', true)
            ->set('newCustomerName', 'Fernanda Ribeiro')
            ->set('newCustomerPhone', '48998877665')
            ->call('save')
            ->assertHasNoErrors();

        $customer = Customer::where('cpf', '11144477735')->first();
        $this->assertNotNull($customer);
        $this->assertSame('Fernanda Ribeiro', $customer->name);

        $appointment = Appointment::first();
        $this->assertSame($customer->id, $appointment->customer_id);
    }

    public function test_cannot_save_without_picking_a_slot(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 40, 'active' => true, 'position' => 0]);
        $professional = Professional::create(['name' => 'Ana', 'working_hours' => $this->fullWeekWorkingHours(), 'active' => true, 'position' => 0]);

        Livewire::actingAs($admin, 'admin')
            ->test(AppointmentsCreate::class)
            ->set('selectedServiceId', $service->id)
            ->set('selectedProfessionalId', $professional->id)
            ->call('save')
            ->assertHasErrors('selectedSlotStartsAt');

        $this->assertSame(0, Appointment::count());
    }

    public function test_double_booked_slot_is_rejected_at_save_time(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 40, 'active' => true, 'position' => 0]);
        $professional = Professional::create(['name' => 'Ana', 'working_hours' => $this->fullWeekWorkingHours(), 'active' => true, 'position' => 0]);
        $existingCustomer = Customer::create(['name' => 'Já Marcado', 'cpf' => '84088521330']);
        $bookingCustomer = Customer::create(['name' => 'Marcos Andrade', 'cpf' => '52998224725']);

        $test = Livewire::actingAs($admin, 'admin')
            ->test(AppointmentsCreate::class)
            ->set('selectedServiceId', $service->id)
            ->set('selectedProfessionalId', $professional->id);

        $slot = $this->firstAvailableSlot($test);

        // Someone else takes this exact slot right before this admin saves.
        Appointment::create([
            'customer_id' => $existingCustomer->id,
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'starts_at' => $slot,
            'ends_at' => Carbon::parse($slot)->addMinutes(30),
            'status' => 'confirmed',
        ]);

        $test->call('selectSlot', $slot)
            ->set('customerCpf', '52998224725')
            ->call('searchCustomer')
            ->call('save')
            ->assertHasErrors('selectedSlotStartsAt');

        $this->assertSame(1, Appointment::count());
    }
}
