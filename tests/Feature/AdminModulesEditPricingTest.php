<?php

namespace Tests\Feature;

use App\Livewire\Admin\Modules\Edit as ModulesEdit;
use App\Models\HubLink;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Um tenant já existente pode ligar/desligar módulos depois do cadastro --
 * o preço precisa alternar entre as duas faixas fixas (Tenant::priceFor())
 * do mesmo jeito que no Signup, não mais somar por módulo.
 */
class AdminModulesEditPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_enabling_the_first_module_moves_the_price_from_simple_to_essential(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $test = Livewire::actingAs($admin, 'admin')->test(ModulesEdit::class);

        $test->assertSet('enabled.scheduling', false)
            ->assertSee('9,99');

        $test->set('enabled.scheduling', true)
            ->assertSee('49,90')
            ->assertSee('Hub Essencial')
            ->call('save');

        $this->assertTrue($tenant->fresh()->hasModule('scheduling'));
        $this->assertSame(49.90, $tenant->fresh()->monthlyPrice());
    }

    public function test_disabling_the_last_module_moves_the_price_back_to_simple(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $tenant->modules()->create(['module_key' => 'scheduling']);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $this->assertSame(49.90, $tenant->monthlyPrice());

        Livewire::actingAs($admin, 'admin')->test(ModulesEdit::class)
            ->set('enabled.scheduling', false)
            ->assertSee('9,99')
            ->call('save');

        $this->assertFalse($tenant->fresh()->hasModule('scheduling'));
        $this->assertSame(9.99, $tenant->fresh()->monthlyPrice());
    }

    public function test_adding_a_second_module_moves_to_the_flat_full_price(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $tenant->modules()->create(['module_key' => 'scheduling']);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(ModulesEdit::class)
            ->set('enabled.catalog', true)
            ->assertSee('129,90')
            ->call('save');

        $tenant->refresh();
        $this->assertCount(2, $tenant->modules);
        $this->assertSame(129.90, $tenant->monthlyPrice());
    }

    public function test_enabling_scheduling_creates_the_hub_button_when_none_exists_yet(): void
    {
        // Mirrors a real gap found in production: a tenant set up before
        // scheduling was chosen (or set up by hand, outside Signup) never
        // gets a HubLink row for it -- enabling the module here must create
        // one, or the button never appears anywhere, not even as a toggle
        // in Hub Digital's own wizard.
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        HubLink::create(['type' => 'address', 'enabled' => true, 'position' => 0]);

        Livewire::actingAs($admin, 'admin')->test(ModulesEdit::class)
            ->set('enabled.scheduling', true)
            ->call('save');

        $link = HubLink::where('type', 'scheduling')->first();
        $this->assertNotNull($link);
        $this->assertTrue($link->enabled);
        $this->assertSame(1, $link->position);
    }

    public function test_enabling_scheduling_re_enables_an_existing_but_disabled_hub_button(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        HubLink::create(['type' => 'scheduling', 'enabled' => false, 'label' => 'Marque seu horário', 'position' => 2]);

        Livewire::actingAs($admin, 'admin')->test(ModulesEdit::class)
            ->set('enabled.scheduling', true)
            ->call('save');

        $link = HubLink::where('type', 'scheduling')->first();
        $this->assertTrue($link->enabled);
        // Custom label from before survives -- re-enabling isn't a reset.
        $this->assertSame('Marque seu horário', $link->label);
    }

    public function test_disabling_scheduling_disables_the_hub_button_instead_of_deleting_it(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $tenant->modules()->create(['module_key' => 'scheduling']);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        HubLink::create(['type' => 'scheduling', 'enabled' => true, 'label' => 'Marque seu horário', 'position' => 0]);

        Livewire::actingAs($admin, 'admin')->test(ModulesEdit::class)
            ->set('enabled.scheduling', false)
            ->call('save');

        $link = HubLink::where('type', 'scheduling')->first();
        $this->assertNotNull($link);
        $this->assertFalse($link->enabled);
        $this->assertSame('Marque seu horário', $link->label);
    }
}
