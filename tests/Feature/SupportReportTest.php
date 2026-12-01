<?php

namespace Tests\Feature;

use App\Livewire\Admin\Leo;
use App\Livewire\Dev\Problemas\Index as ProblemasIndex;
use App\Livewire\Dev\Problemas\Show as ProblemasShow;
use App\Mail\SupportReportReceived;
use App\Models\AdminNotification;
use App\Models\SupportReport;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** "Relatar problema" no Léo -> painel.lshubs.com + e-mail pra equipe. */
class SupportReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_reports_a_problem_from_leo_and_dev_gets_email(): void
    {
        Mail::fake();
        $dev = User::factory()->dev()->create(['email' => 'equipe@lshubs.test']);
        $tenant = Tenant::factory()->create(['name' => 'Loja Gama', 'trial_ends_at' => now()->addDays(5)]);
        TenantContext::set($tenant);
        $admin = User::factory()->admin($tenant)->create();

        Livewire::actingAs($admin, 'admin')->test(Leo::class)
            ->set('messages', [
                ['role' => 'user', 'text' => 'Agendamentos do dia 18/11'],
                ['role' => 'model', 'text' => 'Nenhum agendamento amanhã.'],
            ])
            ->call('reportProblem', 'Pedi 18/11 e ele falou de amanhã', 1, true)
            ->assertSee('avisei a equipe');

        $report = SupportReport::query()->sole();
        $this->assertSame($tenant->id, $report->tenant_id);
        $this->assertSame('Pedi 18/11 e ele falou de amanhã', $report->message);
        $this->assertTrue($report->transcript[1]['flagged']);
        $this->assertSame('Agendamentos do dia 18/11', $report->transcript[0]['text']);
        Mail::assertQueued(SupportReportReceived::class, fn ($m) => $m->hasTo('equipe@lshubs.test'));
    }

    public function test_report_needs_a_description_unless_an_answer_was_flagged(): void
    {
        Mail::fake();
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(5)]);
        TenantContext::set($tenant);
        $admin = User::factory()->admin($tenant)->create();

        Livewire::actingAs($admin, 'admin')->test(Leo::class)
            ->call('reportProblem', '   ', null, true)
            ->assertHasErrors('report');
        $this->assertSame(0, SupportReport::query()->count());

        Livewire::actingAs($admin, 'admin')->test(Leo::class)
            ->set('messages', [['role' => 'model', 'text' => 'Resposta qualquer']])
            ->call('reportProblem', '', 0, false);
        $this->assertNull(SupportReport::query()->sole()->transcript);
    }

    public function test_dev_sees_resolves_and_store_gets_notified(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Loja Gama', 'trial_ends_at' => now()->addDays(5)]);
        $report = SupportReport::query()->create(['tenant_id' => $tenant->id, 'message' => 'Léo errou a data', 'transcript' => [['role' => 'model', 'text' => 'Nenhum agendamento', 'flagged' => true]]]);
        $dev = User::factory()->dev()->create();

        Livewire::actingAs($dev, 'dev')->test(ProblemasIndex::class)->assertSee('Loja Gama')->assertSee('Léo errou a data');
        Livewire::actingAs($dev, 'dev')->test(ProblemasShow::class, ['report' => $report])
            ->assertSee('marcada como errada')
            ->set('note', 'Corrigi a agenda do Léo.')
            ->call('resolve');

        $this->assertSame('resolvido', $report->fresh()->status);
        TenantContext::set($tenant);
        $n = AdminNotification::query()->sole();
        $this->assertSame('support', $n->type);
        $this->assertStringContainsString('#'.$report->id, $n->title);
        $this->assertSame('Corrigi a agenda do Léo.', $n->body);
    }

    public function test_email_renders(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Loja Gama']);
        $report = SupportReport::query()->create(['tenant_id' => $tenant->id, 'message' => 'Teste', 'transcript' => [['role' => 'user', 'text' => 'oi', 'flagged' => false]]]);

        $html = (new SupportReportReceived($report))->render();
        $this->assertStringContainsString('Loja Gama', $html);
        $this->assertStringContainsString('/problemas/'.$report->id, $html);
    }

    public function test_customer_reports_from_hub_chat(): void
    {
        Mail::fake();
        User::factory()->dev()->create(['email' => 'equipe@lshubs.test']);
        $tenant = Tenant::factory()->create(['name' => 'Loja Delta', 'hub_assistant_enabled' => true]);
        TenantContext::set($tenant);

        $error = Livewire::test(\App\Livewire\Portal\HubChat::class)
            ->set('messages', [['role' => 'divider', 'text' => 'Conversa anterior'], ['role' => 'user', 'text' => 'quero agendar'], ['role' => 'model', 'text' => 'Não entendi.']])
            ->call('reportProblem', 'Não consegui agendar', 2, true, '48 99999-1111')
            ->assertDispatched('report-sent');

        $r = SupportReport::query()->sole();
        $this->assertSame('hub', $r->source);
        $this->assertSame($tenant->id, $r->tenant_id);
        $this->assertSame('48 99999-1111', $r->contact);
        $this->assertCount(2, $r->transcript); // o separador "Conversa anterior" fica de fora
        $this->assertTrue($r->transcript[1]['flagged']);
        Mail::assertQueued(SupportReportReceived::class);
    }

    public function test_visitor_reports_from_landing_and_is_rate_limited(): void
    {
        Mail::fake();
        $c = Livewire::test(\App\Livewire\Public\LandingChat::class)
            ->set('messages', [['role' => 'user', 'text' => 'quanto custa?'], ['role' => 'model', 'text' => 'R$ 1000']]);

        $this->assertSame('', $c->call('reportProblem', 'Preço errado', 1, true, '')->effects['returns'][0] ?? null);
        $this->assertSame('landing', SupportReport::query()->sole()->source);
        $this->assertNull(SupportReport::query()->sole()->tenant_id);

        $c->call('reportProblem', 'de novo', null, false, '')->call('reportProblem', 'de novo', null, false, '');
        $last = $c->call('reportProblem', 'mais uma', null, false, '')->effects['returns'][0] ?? '';
        $this->assertStringContainsString('vários avisos', $last);
        $this->assertSame(3, SupportReport::query()->count());
    }

    public function test_chats_show_the_report_button(): void
    {
        $this->get('http://'.config('ardesk.base_domain').'/')->assertOk()->assertSee('Relatar um problema');
    }
}
