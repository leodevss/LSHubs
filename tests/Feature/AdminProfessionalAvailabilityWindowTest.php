<?php

namespace Tests\Feature;

use App\Livewire\Admin\Professionals\Edit as ProfessionalsEdit;
use App\Models\Professional;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProfessionalAvailabilityWindowTest extends TestCase
{
    use RefreshDatabase;

    private function schedulingTenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'scheduling']);

        return $tenant;
    }

    public function test_admin_can_set_an_availability_window(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $professional = Professional::create(['name' => 'Auxiliar Administrativo', 'active' => true, 'position' => 0]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProfessionalsEdit::class, ['professional' => $professional])
            ->assertSet('availableFrom', '')
            ->assertSet('availableUntil', '')
            ->set('availableFrom', now()->toDateString())
            ->set('availableUntil', now()->addDays(14)->toDateString())
            ->call('save')
            ->assertHasNoErrors();

        $professional->refresh();
        $this->assertSame(now()->toDateString(), $professional->available_from->toDateString());
        $this->assertSame(now()->addDays(14)->toDateString(), $professional->available_until->toDateString());
    }

    public function test_available_until_before_available_from_is_rejected(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $professional = Professional::create(['name' => 'Auxiliar Administrativo', 'active' => true, 'position' => 0]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProfessionalsEdit::class, ['professional' => $professional])
            ->set('availableFrom', now()->addDays(10)->toDateString())
            ->set('availableUntil', now()->addDays(2)->toDateString())
            ->call('save')
            ->assertHasErrors('availableUntil');
    }

    public function test_admin_can_set_a_lunch_break_for_a_day(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $professional = Professional::create(['name' => 'Ana', 'active' => true, 'position' => 0]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProfessionalsEdit::class, ['professional' => $professional])
            ->assertSet('schedule.tue.hasBreak', false)
            ->set('schedule.tue.enabled', true)
            ->set('schedule.tue.open', '08:00')
            ->set('schedule.tue.close', '18:00')
            ->set('schedule.tue.hasBreak', true)
            ->set('schedule.tue.breakStart', '12:00')
            ->set('schedule.tue.breakEnd', '13:00')
            ->call('save')
            ->assertHasNoErrors();

        $hours = $professional->fresh()->working_hours;
        $this->assertSame('12:00', $hours['tue']['break_start']);
        $this->assertSame('13:00', $hours['tue']['break_end']);
    }

    public function test_break_end_before_break_start_is_rejected(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $professional = Professional::create(['name' => 'Ana', 'active' => true, 'position' => 0]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProfessionalsEdit::class, ['professional' => $professional])
            ->set('schedule.tue.enabled', true)
            ->set('schedule.tue.open', '08:00')
            ->set('schedule.tue.close', '18:00')
            ->set('schedule.tue.hasBreak', true)
            ->set('schedule.tue.breakStart', '13:00')
            ->set('schedule.tue.breakEnd', '12:00')
            ->call('save')
            ->assertHasErrors('schedule.tue.breakEnd');
    }

    public function test_break_outside_working_hours_is_rejected(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $professional = Professional::create(['name' => 'Ana', 'active' => true, 'position' => 0]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProfessionalsEdit::class, ['professional' => $professional])
            ->set('schedule.tue.enabled', true)
            ->set('schedule.tue.open', '08:00')
            ->set('schedule.tue.close', '12:00')
            ->set('schedule.tue.hasBreak', true)
            ->set('schedule.tue.breakStart', '12:30')
            ->set('schedule.tue.breakEnd', '13:00')
            ->call('save')
            ->assertHasErrors('schedule.tue.breakEnd');
    }

    public function test_clearing_the_window_makes_it_recur_indefinitely_again(): void
    {
        $tenant = $this->schedulingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $professional = Professional::create([
            'name' => 'Auxiliar Administrativo',
            'available_from' => now()->toDateString(),
            'available_until' => now()->addDays(5)->toDateString(),
            'active' => true,
            'position' => 0,
        ]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProfessionalsEdit::class, ['professional' => $professional])
            ->assertSet('availableFrom', now()->toDateString())
            ->set('availableFrom', '')
            ->set('availableUntil', '')
            ->call('save')
            ->assertHasNoErrors();

        $professional->refresh();
        $this->assertNull($professional->available_from);
        $this->assertNull($professional->available_until);
    }
}
