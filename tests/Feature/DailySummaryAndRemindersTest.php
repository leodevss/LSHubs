<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Livewire\Admin\WhatsAppSettings\Edit as WhatsAppSettings;
use App\Livewire\Portal\AppointmentRespond;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\DailySummary;
use App\Support\TenantContext;
use App\Support\WhatsAppNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class DailySummaryAndRemindersTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::factory()->create(['name' => 'Studio Teste', 'subdomain' => 'studioteste', 'trial_ends_at' => now()->addDays(10)]);
        foreach (['scheduling', 'invoicing'] as $m) {
            TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => $m]);
        }
        $this->tenant = $this->tenant->fresh();
        TenantContext::set($this->tenant);

        $notifier = Mockery::mock(WhatsAppNotifier::class);
        $notifier->shouldReceive('send')->andReturnUsing(function ($t, $phone, $message) {
            $this->sent[] = ['phone' => $phone, 'message' => $message];
        });
        $this->app->instance(WhatsAppNotifier::class, $notifier);
    }

    private function appointmentAt(\Illuminate\Support\Carbon $start, string $customerName = 'Mariana Lopes'): Appointment
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => $customerName, 'phone' => '48988776655']);
        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 50, 'active' => true, 'position' => 0]);
        $pro = Professional::create(['name' => 'Ana', 'working_hours' => Professional::defaultWorkingHours(), 'active' => true, 'position' => 0]);

        return Appointment::create(['customer_id' => $customer->id, 'professional_id' => $pro->id, 'service_id' => $service->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30), 'status' => 'confirmed']);
    }

    public function test_daily_summary_lists_agenda_due_and_late_invoices(): void
    {
        User::factory()->admin($this->tenant)->create(['name' => 'Leonardo Souza']);
        $this->appointmentAt(now()->setTime(14, 0));
        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Carlos Dias']);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $c->id, 'amount' => 150, 'status' => 'pendente', 'due_date' => now()]);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $c->id, 'amount' => 300, 'status' => 'atrasado', 'due_date' => now()->subDays(5)]);

        $text = DailySummary::build($this->tenant);

        $this->assertStringStartsWith('Bom dia, Leonardo! Aqui é o Léo, seu assistente no LSHubs.', $text);
        $this->assertStringContainsString('*Agenda de hoje:* 1 horário', $text);
        $this->assertStringContainsString('• 14:00 · Mariana · Corte', $text);
        $this->assertStringContainsString('*Vencem hoje:* 1 cobrança, R$ 150,00', $text);
        $this->assertStringContainsString('*Atrasadas:* 1 cobrança, R$ 300,00 (Carlos)', $text);
        $this->assertStringContainsString('/admin/leo', $text);
    }

    public function test_summary_goes_only_to_stores_that_turned_it_on(): void
    {
        $this->tenant->update(['daily_summary_enabled' => true, 'daily_summary_phone' => '48911112222']);
        Tenant::factory()->create(['daily_summary_enabled' => false, 'daily_summary_phone' => '48933334444', 'trial_ends_at' => now()->addDays(5)]);
        $this->appointmentAt(now('America/Sao_Paulo')->setTime(14, 0));

        $this->artisan('app:send-daily-summaries')->assertSuccessful();

        $this->assertCount(1, $this->sent);
        $this->assertSame('48911112222', $this->sent[0]['phone']);
    }

    public function test_summary_is_not_sent_on_a_day_with_nothing(): void
    {
        $this->tenant->update(['daily_summary_enabled' => true, 'daily_summary_phone' => '48911112222']);
        $this->appointmentAt(now('America/Sao_Paulo')->addDays(3)->setTime(14, 0)); // só daqui a 3 dias

        $this->artisan('app:send-daily-summaries')->expectsOutputToContain('1 sem novidade')->assertSuccessful();

        $this->assertCount(0, $this->sent);
    }

    public function test_reminder_goes_the_day_before_once_with_a_working_link(): void
    {
        $tomorrow = $this->appointmentAt(now()->addDay()->setTime(15, 0));
        $this->appointmentAt(now()->addDays(3)->setTime(9, 0), 'Outra Pessoa');

        $this->artisan('app:send-appointment-reminders')->assertSuccessful();
        $this->artisan('app:send-appointment-reminders')->assertSuccessful(); // não repete

        $this->assertCount(1, $this->sent);
        $msg = $this->sent[0]['message'];
        $this->assertStringContainsString(', Mariana! Tudo bem? Aqui é o Léo, assistente virtual da Studio Teste.', $msg);
        $this->assertStringContainsString('Passando pra lembrar do seu horário *amanhã*: *Corte* com Ana', $msg);
        $this->assertStringContainsString('às 15:00*', $msg);
        $this->assertStringContainsString('/horario/'.$tomorrow->id.'/'.$tomorrow->respondToken(), $msg);
        $this->assertNotNull($tomorrow->fresh()->reminder_sent_at);
    }

    public function test_store_can_turn_reminders_off(): void
    {
        $this->tenant->update(['appointment_reminders_enabled' => false]);
        $this->appointmentAt(now()->addDay()->setTime(15, 0));

        $this->artisan('app:send-appointment-reminders')->assertSuccessful();

        $this->assertCount(0, $this->sent);
    }

    public function test_customer_confirms_or_reschedules_through_the_link(): void
    {
        Bus::fake();
        $this->tenant->update(['daily_summary_phone' => '48911112222']);
        $a = $this->appointmentAt(now()->addDay()->setTime(15, 0));

        $this->get('http://studioteste.ardesk.test/horario/'.$a->id.'/token-errado')->assertNotFound();
        $this->get('http://studioteste.ardesk.test/horario/'.$a->id.'/'.$a->respondToken())->assertOk()->assertSee('Confirmo, estarei lá');

        Livewire::test(AppointmentRespond::class, ['appointment' => $a, 'token' => $a->respondToken()])
            ->call('confirm')
            ->assertSee('Presença confirmada!');
        $this->assertNotNull($a->fresh()->customer_confirmed_at);

        Livewire::test(AppointmentRespond::class, ['appointment' => $a, 'token' => $a->respondToken()])
            ->call('cancelAndReschedule')
            ->assertRedirect(route('portal.scheduling.index', ['service' => $a->service_id]));
        $this->assertSame('cancelled', $a->fresh()->status);
        Bus::assertDispatched(SendWhatsAppMessage::class); // lojista avisado
        $this->assertSame(['confirmed', 'cancelled'], \App\Models\AdminNotification::query()->orderBy('id')->pluck('type')->all()); // e no sininho
    }

    public function test_settings_require_a_phone_to_turn_the_summary_on(): void
    {
        $admin = User::factory()->admin($this->tenant)->create();

        Livewire::actingAs($admin, 'admin')->test(WhatsAppSettings::class)
            ->set('dailySummaryEnabled', true)
            ->call('saveAutomations')->assertHasErrors('dailySummaryPhone')
            ->set('dailySummaryPhone', '(48) 99111-2222')
            ->set('appointmentRemindersEnabled', false)
            ->call('saveAutomations')->assertHasNoErrors()
            ->assertSee('Ver como fica o resumo de hoje');

        $t = $this->tenant->fresh();
        $this->assertTrue($t->daily_summary_enabled);
        $this->assertSame('48991112222', $t->daily_summary_phone);
        $this->assertFalse($t->appointment_reminders_enabled);
    }
}
