<?php

namespace Tests\Feature;

use App\Livewire\Admin\Professionals\Edit as ProfessionalsEdit;
use App\Livewire\Professional\Auth\Login as ProfessionalLogin;
use App\Livewire\Professional\Schedule\Index as ScheduleIndex;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Nivel 2.5 -- a professional's own login, scoped to their own day's
 * schedule only. Guard isolation follows the same pattern proven in
 * GuardIsolationTest for dev/admin/portal.
 */
class ProfessionalPanelTest extends TestCase
{
    use RefreshDatabase;

    private function schedulingTenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'scheduling']);

        return $tenant;
    }

    public function test_professional_credentials_do_not_authenticate_other_guards(): void
    {
        $tenant = $this->schedulingTenant();
        TenantContext::set($tenant);
        $professional = Professional::create(['name' => 'Ana', 'active' => true, 'position' => 0]);
        $user = User::factory()->professional($tenant, $professional)->create([
            'email' => 'ana@clinica.test',
            'password' => bcrypt('secret123'),
        ]);

        Auth::guard('professional')->login($user);

        $this->assertTrue(Auth::guard('professional')->check());
        $this->assertFalse(Auth::guard('admin')->check());
        $this->assertFalse(Auth::guard('dev')->check());

        $attemptedOnAdmin = Auth::guard('admin')->attempt([
            'email' => 'ana@clinica.test',
            'password' => 'secret123',
        ]);
        $this->assertFalse($attemptedOnAdmin, 'The admin guard must never authenticate a type=professional user.');
    }

    public function test_professional_credentials_only_resolve_for_their_own_tenant(): void
    {
        $tenantA = $this->schedulingTenant();
        $tenantB = $this->schedulingTenant();

        TenantContext::set($tenantA);
        $professionalA = Professional::create(['name' => 'Ana', 'active' => true, 'position' => 0]);
        User::factory()->professional($tenantA, $professionalA)->create([
            'email' => 'ana@clinica-a.test',
            'password' => bcrypt('secret123'),
        ]);

        TenantContext::set($tenantB);
        $attempted = Auth::guard('professional')->attempt([
            'email' => 'ana@clinica-a.test',
            'password' => 'secret123',
        ]);
        $this->assertFalse($attempted, "A professional's credentials must not resolve on a different tenant's host.");

        TenantContext::set($tenantA);
        $attempted = Auth::guard('professional')->attempt([
            'email' => 'ana@clinica-a.test',
            'password' => 'secret123',
        ]);
        $this->assertTrue($attempted);
    }

    public function test_professional_only_sees_their_own_appointments_for_the_day(): void
    {
        $tenant = $this->schedulingTenant();
        TenantContext::set($tenant);

        $service = Service::create(['name' => 'Consulta', 'duration_minutes' => 30, 'price' => 100, 'active' => true, 'position' => 0]);
        $ana = Professional::create(['name' => 'Ana', 'active' => true, 'position' => 0]);
        $bruno = Professional::create(['name' => 'Bruno', 'active' => true, 'position' => 1]);
        $customerAna = Customer::create(['name' => 'Cliente da Ana', 'cpf' => '52998224725']);
        $customerBruno = Customer::create(['name' => 'Cliente do Bruno', 'cpf' => '84088521330']);

        $today = now()->setTime(10, 0);

        Appointment::create([
            'customer_id' => $customerAna->id,
            'professional_id' => $ana->id,
            'service_id' => $service->id,
            'starts_at' => $today,
            'ends_at' => $today->copy()->addMinutes(30),
            'status' => 'confirmed',
        ]);

        Appointment::create([
            'customer_id' => $customerBruno->id,
            'professional_id' => $bruno->id,
            'service_id' => $service->id,
            'starts_at' => $today->copy()->addHour(),
            'ends_at' => $today->copy()->addHour()->addMinutes(30),
            'status' => 'confirmed',
        ]);

        $anaUser = User::factory()->professional($tenant, $ana)->create();

        $appointments = Livewire::actingAs($anaUser, 'professional')
            ->test(ScheduleIndex::class)
            ->viewData('appointments');

        $this->assertCount(1, $appointments);
        $this->assertSame('Cliente da Ana', $appointments->first()->customer->name);
    }

    public function test_admin_creates_professional_access_and_the_professional_can_then_log_in(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $professional = Professional::create(['name' => 'Ana', 'active' => true, 'position' => 0]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProfessionalsEdit::class, ['professional' => $professional])
            ->assertSet('accessUser', null)
            ->set('accessEmail', 'ana@clinica.test')
            ->set('accessPassword', 'senhasegura123')
            ->call('createAccess')
            ->assertHasNoErrors();

        $professionalUser = User::where('email', 'ana@clinica.test')->first();
        $this->assertNotNull($professionalUser);
        $this->assertSame('professional', $professionalUser->type);
        $this->assertSame($professional->id, $professionalUser->professional_id);
        $this->assertSame($tenant->id, $professionalUser->tenant_id);

        TenantContext::set($tenant);
        Livewire::test(ProfessionalLogin::class)
            ->set('email', 'ana@clinica.test')
            ->set('password', 'senhasegura123')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertTrue(Auth::guard('professional')->check());
    }

    public function test_resetting_professional_access_password_updates_the_existing_login(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $professional = Professional::create(['name' => 'Ana', 'active' => true, 'position' => 0]);
        User::factory()->professional($tenant, $professional)->create(['email' => 'ana@clinica.test']);

        Livewire::actingAs($admin, 'admin')
            ->test(ProfessionalsEdit::class, ['professional' => $professional])
            ->assertSet('accessUser.email', 'ana@clinica.test')
            ->set('accessPassword', 'novaSenha123')
            ->call('resetAccessPassword')
            ->assertHasNoErrors();

        TenantContext::set($tenant);
        $attempted = Auth::guard('professional')->attempt([
            'email' => 'ana@clinica.test',
            'password' => 'novaSenha123',
        ]);
        $this->assertTrue($attempted);
    }
}
