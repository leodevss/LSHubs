<?php

namespace Tests\Feature;

use App\Livewire\Admin\Appointments\Index as AppointmentsIndex;
use App\Livewire\Admin\Professionals\Index as ProfessionalsIndex;
use App\Livewire\Admin\Quotes\Index as QuotesIndex;
use App\Livewire\Admin\ServiceOrders\Index as ServiceOrdersIndex;
use App\Livewire\Admin\Services\Index as ServicesIndex;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Quote;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminListsPhase3Test extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        foreach (['scheduling', 'service_orders'] as $m) {
            TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => $m]);
        }
        TenantContext::set($this->tenant->fresh());
        $this->actingAs(User::factory()->admin($this->tenant)->create(), 'admin');
    }

    public function test_appointments_are_split_by_period_and_past_ones_are_hidden_by_default(): void
    {
        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Cliente Hoje']);
        $old = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Cliente Antigo']);
        $p = Professional::create(['name' => 'Ana', 'active' => true]);
        $mk = fn ($cust, $start) => Appointment::query()->create(['customer_id' => $cust->id, 'professional_id' => $p->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => 'confirmed']);
        $mk($c, now()->setTime(23, 0));
        $mk($c, now()->addDay()->setTime(10, 0));
        $mk($old, now()->subDays(5)->setTime(10, 0));

        Livewire::test(AppointmentsIndex::class)
            ->assertViewHas('counts', fn ($c) => $c['hoje'] === 1 && $c['amanha'] === 1 && $c['proximos'] === 2 && $c['anteriores'] === 1)
            ->assertSee('Cliente Hoje')
            ->assertDontSee('Cliente Antigo')
            ->set('period', 'anteriores')
            ->assertSee('Cliente Antigo')
            ->assertDontSee('Cliente Hoje');
    }

    public function test_services_quick_add_and_save(): void
    {
        Livewire::test(ServicesIndex::class)
            ->set('newName', 'Limpeza de split')->set('newDuration', '60')->set('newPrice', '180')
            ->call('addService')
            ->assertDispatched('service-added')
            ->assertSee('Limpeza de split')
            ->set('services.0.price', '200')
            ->call('save')
            ->assertDispatched('saved');

        $this->assertEquals(200, Service::query()->sole()->price);
    }

    public function test_professional_card_shows_working_days(): void
    {
        Professional::create(['name' => 'Bruno', 'active' => true, 'working_hours' => ['mon' => ['open' => '08:00', 'close' => '18:00']]]);

        Livewire::test(ProfessionalsIndex::class)->assertSee('Bruno')->assertSee('Editar horários');
    }

    public function test_quotes_search_and_service_orders_filter(): void
    {
        Quote::query()->create(['client_name' => 'Padaria Central', 'client_location' => 'Centro']);
        Quote::query()->create(['client_name' => 'Mercado Bom Preço']);

        Livewire::test(QuotesIndex::class)
            ->assertSee('Padaria Central')
            ->set('search', 'mercado')
            ->assertSee('Mercado Bom Preço')
            ->assertDontSee('Padaria Central');

        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
        ServiceOrder::query()->create(['customer_id' => $c->id, 'status' => 'aberta', 'description' => 'Instalação split sala']);
        ServiceOrder::query()->create(['customer_id' => $c->id, 'status' => 'concluida', 'description' => 'Higienização quarto']);

        Livewire::test(ServiceOrdersIndex::class)
            ->assertViewHas('counts', fn ($c) => $c['todas'] === 2 && $c['aberta'] === 1)
            ->set('status', 'concluida')
            ->assertSee('Higienização quarto')
            ->assertDontSee('Instalação split sala')
            ->set('status', 'todas')->set('search', 'instalação')
            ->assertSee('Instalação split sala');
    }
}
