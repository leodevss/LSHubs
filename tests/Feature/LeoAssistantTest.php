<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Leo;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\HubModuleSetting;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Professional;
use App\Models\Quote;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\EvolutionApiClient;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class LeoAssistantTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['assistente.gemini.key' => 'test-key', 'services.evolution.url' => null]);
        Cache::flush();

        $this->tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7), 'asaas_api_key' => 'asaas-test']);
        TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => 'invoicing']);
        TenantContext::set($this->tenant->fresh());
        $this->admin = User::factory()->admin($this->tenant)->create();
        $this->actingAs($this->admin, 'admin');
    }

    private function fakeCall(string $name, array $args = []): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['functionCall' => ['name' => $name, 'args' => (object) $args]]]], 'finishReason' => 'STOP']],
            ]),
            'api-sandbox.asaas.com/*' => Http::response(['id' => 'dun_123']),
            '*asaas.com/*' => Http::response(['id' => 'dun_123']),
        ]);
    }

    /** @return array{0: Customer, 1: Invoice} */
    private function overdueCustomer(string $name, int $daysLate, bool $completeAddress = true): array
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => $name,
            'phone' => '49999990000',
            'address_number' => $completeAddress ? '100' : null,
            'address_neighborhood' => $completeAddress ? 'Centro' : null,
            'address_zip' => '89000-000',
        ]);
        $invoice = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer->id,
            'amount' => 480,
            'status' => 'atrasado',
            'due_date' => now()->subDays($daysLate),
            'asaas_charge_id' => 'pay_'.$customer->id,
        ]);

        return [$customer, $invoice];
    }

    public function test_leo_page_renders_with_pwa_manifest(): void
    {
        $this->get("http://{$this->tenant->subdomain}.ardesk.test/admin/leo")
            ->assertOk()
            ->assertSee('Léo')
            ->assertSee('/leo.webmanifest', false)
            ->assertSeeLivewire(Leo::class);
    }

    public function test_who_did_not_pay_lists_debtors_without_sending_names_to_ai(): void
    {
        $this->overdueCustomer('Maria Devedora', 40);
        $this->overdueCustomer('João Atrasado', 5);
        $this->fakeCall('listar_inadimplentes', ['periodo' => 'todos']);

        Livewire::test(Leo::class)
            ->set('input', 'Quais clientes não pagaram esse mês?')
            ->call('send')
            ->call('reply')
            ->assertSee('2 clientes atrasados')
            ->assertSee('Maria Devedora')
            ->assertSee('João Atrasado')
            ->assertSee('Sim, negativar 1 no Serasa');

        // Uma única chamada ao Gemini, e sem nenhum nome de cliente nela.
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => ! str_contains(json_encode($request->data()), 'Maria'));
    }

    public function test_serasa_only_happens_after_confirmation_and_only_for_eligible(): void
    {
        [, $old] = $this->overdueCustomer('Maria Devedora', 40);
        [, $recent] = $this->overdueCustomer('João Atrasado', 5);
        $this->fakeCall('negativar_atrasados');

        $leo = Livewire::test(Leo::class)
            ->set('input', 'manda pro serasa')
            ->call('send')
            ->call('reply');

        $this->assertNull($old->fresh()->asaas_dunning_id, 'nada pode ser negativado antes de confirmar');

        $leo->call('confirmSerasa', 1)->assertSee('Feito! Enviei');

        $this->assertSame('dun_123', $old->fresh()->asaas_dunning_id);
        $this->assertNull($recent->fresh()->asaas_dunning_id);

        // Confirmar de novo o mesmo cartão não reenvia.
        $leo->call('confirmSerasa', 1);
        Http::assertSentCount(2); // 1 Gemini + 1 Asaas
    }

    public function test_reminders_are_queued_spaced_out_after_confirmation(): void
    {
        Queue::fake();
        $this->overdueCustomer('Maria Devedora', 40);
        $this->overdueCustomer('João Atrasado', 5);

        Livewire::test(Leo::class)
            ->call('shortcut', 'listar_inadimplentes')
            ->call('confirmReminders', 1)
            ->assertSee('2 lembretes');

        Queue::assertPushed(SendWhatsAppMessage::class, 2);
    }

    public function test_shortcuts_do_not_use_ai_quota(): void
    {
        Http::fake();
        $this->overdueCustomer('Maria Devedora', 40);

        Livewire::test(Leo::class)
            ->call('shortcut', 'resumo_financeiro', ['periodo' => 'todos'])
            ->assertSee('Atrasado')
            ->assertSee('R$ 480,00');

        Http::assertNothingSent();
    }

    public function test_register_customer_through_form_card(): void
    {
        $this->fakeCall('cadastrar_cliente');

        Livewire::test(Leo::class)
            ->set('input', 'cadastra um cliente novo')
            ->call('send')
            ->call('reply')
            ->assertSee('Cadastrar')
            ->set('newCustomer.name', 'Cliente Novo')
            ->set('newCustomer.cpf', '529.982.247-25')
            ->set('newCustomer.phone', '(49) 99999-1111')
            ->call('saveCustomer', 1)
            ->assertHasNoErrors()
            ->assertSee('Cliente cadastrado!');

        $this->assertTrue(Customer::query()->where('cpf', '52998224725')->where('tenant_id', $this->tenant->id)->exists());
    }

    public function test_hub_visual_change_needs_confirmation(): void
    {
        $this->fakeCall('alterar_visual_hub', ['cor_fundo' => '#1e3a5f', 'frase' => 'Bem-vindo!']);

        $leo = Livewire::test(Leo::class)
            ->set('input', 'muda o fundo do meu hub pra azul marinho')
            ->call('send')
            ->call('reply')
            ->assertSee('Aplicar no Hub');

        $this->assertNotSame('#1e3a5f', HubModuleSetting::query()->first()?->background_color);

        $leo->call('applyHubVisual', 1);

        $this->assertSame('#1e3a5f', HubModuleSetting::query()->first()->background_color);
        $this->assertSame('Bem-vindo!', $this->tenant->fresh()->hub_tagline);
    }

    public function test_invalid_color_from_ai_is_ignored(): void
    {
        $this->fakeCall('alterar_visual_hub', ['cor_fundo' => 'red; background:url(x)']);

        Livewire::test(Leo::class)
            ->set('input', 'muda a cor')
            ->call('send')
            ->call('reply')
            ->assertDontSee('Aplicar no Hub')
            ->assertSee('Me diz o que quer mudar');
    }

    public function test_create_invoice_asks_which_customer_when_name_is_ambiguous_then_creates_it(): void
    {
        $joao1 = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'João Silva']);
        Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'João Pereira']);
        $this->tenant->update(['asaas_api_key' => null]);
        TenantContext::set($this->tenant->fresh());
        $this->fakeCall('criar_cobranca', ['cliente' => 'João', 'valor' => 150, 'vencimento' => now()->addDays(10)->toDateString(), 'descricao' => 'Manutenção']);

        $leo = Livewire::test(Leo::class)
            ->set('input', 'cobra o joão em 150 pra daqui 10 dias, manutenção')
            ->call('send')->call('reply')
            ->assertSee('qual deles?')
            ->assertSee('João Silva')
            ->assertSee('João Pereira')
            ->assertDontSee('Gerar cobrança');

        $this->assertSame(0, Invoice::query()->count());

        $leo->call('selectCustomer', 1, $joao1->id)
            ->assertSee('Gerar cobrança')
            ->assertSee('R$ 150,00')
            ->call('confirmInvoice', 1)
            ->assertSee('Cobrança gerada!');

        $invoice = Invoice::query()->sole();
        $this->assertSame($joao1->id, $invoice->customer_id);
        $this->assertEquals(150, $invoice->amount);
        $this->assertSame('Manutenção', $invoice->description);
    }

    public function test_send_whatsapp_message_after_confirmation(): void
    {
        Queue::fake();
        Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Carla Mendes', 'phone' => '49999990001']);
        $this->fakeCall('enviar_whatsapp', ['cliente' => 'Carla', 'mensagem' => 'Olá, Carla! Seu ar ficou pronto.']);

        $leo = Livewire::test(Leo::class)
            ->set('input', 'avisa a carla que o ar ficou pronto')->call('send')->call('reply')
            ->assertSee('Seu ar ficou pronto.');

        Queue::assertNothingPushed();

        $leo->call('confirmWhatsapp', 1)->assertSee('Mensagem enviada!');

        Queue::assertPushed(SendWhatsAppMessage::class, 1);
    }

    public function test_register_product_after_confirmation(): void
    {
        TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => 'catalog']);
        TenantContext::set($this->tenant->fresh());
        $this->fakeCall('cadastrar_produto', ['nome' => 'Ar Split 9000 BTUs', 'preco' => 1299, 'estoque' => 3]);

        Livewire::test(Leo::class)
            ->set('input', 'cadastra o produto ar split 9000 por 1299, tenho 3')->call('send')->call('reply')
            ->assertSee('R$ 1.299,00')
            ->call('confirmProduct', 1)
            ->assertSee('Produto cadastrado');

        $product = Product::query()->sole();
        $this->assertSame('Ar Split 9000 BTUs', $product->name);
        $this->assertSame(3, $product->stock_quantity);
        $this->assertTrue($product->active);
    }

    public function test_question_from_dashboard_is_sent_automatically(): void
    {
        $this->get("http://{$this->tenant->subdomain}.ardesk.test/admin/leo?q=".urlencode('Quem está devendo?'))
            ->assertOk()
            ->assertSee('Quem está devendo?');

        Livewire::withQueryParams(['q' => 'Quem está devendo?'])->test(Leo::class)
            ->assertSet('waiting', true)
            ->assertSet('messages.0.text', 'Quem está devendo?');
    }

    public function test_dashboard_shows_leo_and_checklist_dismissal_is_permanent(): void
    {
        $url = "http://{$this->tenant->subdomain}.ardesk.test/admin";

        $this->get($url)->assertOk()
            ->assertSee('O que você quer resolver hoje?')
            ->assertSee('/img/leo/avatar-leo.webp', false)
            ->assertSee('Configuração da conta');

        Livewire::test(Dashboard::class)->call('hideChecklist');
        session()->flush();

        $this->actingAs($this->admin, 'admin')->get($url)->assertOk()->assertDontSee('Configuração da conta');
        $this->assertNotNull($this->tenant->fresh()->onboarding_dismissed_at);
    }

    public function test_setup_progress_lists_missing_steps_and_opens_from_dashboard_link(): void
    {
        $this->mock(EvolutionApiClient::class, fn ($m) => $m->shouldReceive('status')->andReturn(['state' => 'close']));

        Livewire::withQueryParams(['setup' => 1])->test(Leo::class)
            ->assertSee('Configuração da conta')
            ->assertSee('Conecte seu WhatsApp')
            ->assertSee('Conecte o Asaas')
            ->assertSee('Fazer agora');
    }

    public function test_asaas_key_is_saved_and_tested_inside_leo_without_reaching_ai(): void
    {
        Http::fake(['*asaas.com/*' => Http::response(['totalCount' => 0, 'data' => []])]);
        $this->tenant->update(['asaas_api_key' => null, 'asaas_webhook_token' => null]);
        TenantContext::set($this->tenant->fresh());
        $this->mock(EvolutionApiClient::class, fn ($m) => $m->shouldReceive('status')->andReturn(['state' => 'close']));

        Livewire::test(Leo::class)
            ->call('setupStep', 'asaas')
            ->assertSee('Salvar e testar')
            ->set('asaasKey', '$aact_prod_000000000000000000000000000000000000')
            ->call('saveAsaas', 1)
            ->assertHasNoErrors()
            ->assertSee('conexão testada com sucesso')
            ->assertSee('Token de autenticação')
            ->assertSet('asaasKey', '');

        $tenant = $this->tenant->fresh();
        $this->assertSame('$aact_prod_000000000000000000000000000000000000', $tenant->asaas_api_key);
        $this->assertNotEmpty($tenant->asaas_webhook_token);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'generativelanguage'));
    }

    public function test_whatsapp_qr_flow_inside_leo(): void
    {
        $state = null;
        $this->mock(EvolutionApiClient::class, function ($m) use (&$state) {
            $m->shouldReceive('status')->andReturnUsing(function () use (&$state) {
                return $state ? ['state' => $state] : null;
            });
            $m->shouldReceive('createInstance')->once()->andReturnUsing(function () use (&$state) {
                $state = 'connecting';
            });
            $m->shouldReceive('qrCode')->andReturn('data:image/png;base64,QRFAKE');
        });

        $leo = Livewire::test(Leo::class)
            ->call('setupStep', 'whatsapp')
            ->assertSee('Gerar QR code')
            ->call('connectWhatsapp')
            ->assertSee('data:image/png;base64,QRFAKE', false)
            ->call('refreshWhatsapp');

        $state = 'open'; // a pessoa escaneou
        $leo->call('refreshWhatsapp')->assertSee('WhatsApp conectado');
    }

    private function withModules(string ...$modules): void
    {
        foreach ($modules as $m) {
            TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => $m]);
        }
        TenantContext::set($this->tenant->fresh());
    }

    public function test_schedule_appointment_in_free_slot_and_offer_options_when_taken(): void
    {
        Queue::fake();
        $this->withModules('scheduling');
        $day = now()->addDays(2)->startOfDay();
        $dayKey = strtolower($day->format('D'));
        $prof = Professional::create(['name' => 'Ana', 'active' => true, 'working_hours' => [$dayKey => ['open' => '08:00', 'close' => '18:00']]]);
        Service::create(['name' => 'Limpeza de split', 'duration_minutes' => 60, 'price' => 180, 'active' => true, 'position' => 1]);
        $ana = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Ana Cliente', 'phone' => '49999990002']);

        $this->fakeCall('criar_agendamento', ['cliente' => 'Ana Cliente', 'servico' => 'limpeza', 'data' => $day->toDateString(), 'hora' => '14:00']);
        Livewire::test(Leo::class)
            ->set('input', 'agenda a ana pra limpeza às 14h')->call('send')->call('reply')
            ->assertSee('Confirmar agendamento')
            ->call('confirmAppointment', 1)
            ->assertSee('Agendado!');

        $appt = Appointment::query()->sole();
        $this->assertSame('14:00', $appt->starts_at->format('H:i'));
        $this->assertSame($prof->id, $appt->professional_id);
        Queue::assertPushed(SendWhatsAppMessage::class, 1);

        // Mesmo horário de novo: está ocupado -> mostra opções pra escolher.
        $this->fakeCall('criar_agendamento', ['cliente' => 'Ana Cliente', 'servico' => 'limpeza', 'data' => $day->toDateString(), 'hora' => '14:00']);
        Livewire::test(Leo::class)
            ->set('input', 'agenda de novo às 14h')->call('send')->call('reply')
            ->assertSee('não está livre')
            ->assertDontSee('Confirmar agendamento')
            ->call('chooseSlot', 1, 0)
            ->assertSee('Confirmar agendamento');
    }

    public function test_open_service_order(): void
    {
        $this->withModules('service_orders');
        Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Joana Silva']);

        $this->fakeCall('criar_ordem_servico', ['cliente' => 'Joana', 'descricao' => 'Instalação split sala', 'valor' => 450]);
        Livewire::test(Leo::class)
            ->set('input', 'abre uma os pra joana')->call('send')->call('reply')
            ->assertSee('Instalação split sala')
            ->call('confirmServiceOrder', 1)
            ->assertSee('aberta');
        $this->assertSame('Instalação split sala', ServiceOrder::query()->sole()->description);
    }

    public function test_create_quote_with_items(): void
    {
        $this->withModules('service_orders');
        $this->fakeCall('criar_orcamento', ['cliente' => 'Padaria Central', 'itens' => [
            ['descricao' => 'Split 9000', 'quantidade' => 2, 'valor_unitario' => 1299],
            ['descricao' => 'Instalação', 'valor_unitario' => 450],
        ]]);
        Livewire::test(Leo::class)
            ->set('input', 'orçamento pra padaria')->call('send')->call('reply')
            ->assertSee('R$ 3.048,00')
            ->call('confirmQuote', 1)
            ->assertSee('Orçamento criado!');
        $this->assertSame(2, Quote::query()->sole()->items()->count());
    }

    public function test_update_product_after_confirmation(): void
    {
        $this->withModules('catalog');
        $product = Product::create(['name' => 'Ar Split 9000 BTUs', 'price' => 1299, 'stock_quantity' => 3, 'active' => true, 'position' => 1]);

        $this->fakeCall('atualizar_produto', ['produto' => 'split 9000', 'preco' => 1199, 'estoque' => 0]);
        Livewire::test(Leo::class)->set('input', 'muda o preço')->call('send')->call('reply')
            ->assertSee('R$ 1.199,00')->call('confirmProductUpdate', 1);
        $this->assertEquals(1199, $product->fresh()->price);
        $this->assertSame(0, $product->fresh()->stock_quantity);
    }

    public function test_update_customer_after_confirmation(): void
    {
        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Marcos Lima', 'phone' => '4899990000']);
        $this->fakeCall('atualizar_cliente', ['cliente' => 'Marcos', 'telefone' => '48 98888-7777', 'ativo' => false]);
        Livewire::test(Leo::class)->set('input', 'muda o telefone do marcos')->call('send')->call('reply')
            ->assertSee('Salvar alteração')->call('confirmCustomerUpdate', 1);
        $this->assertSame('48 98888-7777', $c->fresh()->phone);
        $this->assertFalse($c->fresh()->active);
    }

    public function test_question_about_one_customer_gets_a_real_answer_with_pending_items(): void
    {
        [$customer] = $this->overdueCustomer('Leonardo Zyxwvu', 12);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'amount' => 189.90, 'status' => 'pendente', 'due_date' => now()->addDays(8), 'description' => 'Locação split']);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'amount' => 50, 'status' => 'pago', 'due_date' => now()->subMonth(), 'paid_at' => now()->subMonth()]);
        $customer->update(['contract_ends_at' => now()->addMonths(6), 'contract_monthly_value' => 189.90]);
        $this->fakeCall('ficha_cliente', ['cliente' => 'leonardo', 'assunto' => 'tudo']);

        $leo = Livewire::test(Leo::class)
            ->set('input', 'o que tem de pendente pro cliente leonardo?')
            ->call('send')->call('reply')
            ->assertSee('Leonardo Zyxwvu')
            ->assertSee('2 cobranças em aberto')
            ->assertSee('R$ 669,90')
            ->assertSee('1 atrasada')
            ->assertSee('12 dias de atraso')
            ->assertSee('Locação split')
            ->assertSee('Último pagamento: R$ 50,00')
            ->assertSee('mensalidade de R$ 189,90')
            ->assertSee('Mandar 2ª via no WhatsApp')
            ->assertDontSee('Achei:');

        // Pergunta de continuação ("e o contrato dele?"): sem nome, usa o cliente da conversa.
        $this->fakeCall('ficha_cliente', ['cliente' => '', 'assunto' => 'contrato']);
        $leo->set('input', 'e o contrato dele?')->call('send')->call('reply')
            ->assertSee('Contrato: vai até');

        // A IA nunca recebe o nome nem os valores do cliente vindos do sistema.
        Http::assertSent(fn ($request) => ! str_contains(json_encode($request->data()), 'Zyxwvu') && ! str_contains(json_encode($request->data()), '669,90'));
    }

    public function test_ambiguous_customer_name_asks_which_one_then_answers(): void
    {
        $this->overdueCustomer('João Silva', 3);
        Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'João Pereira']);
        $this->fakeCall('ficha_cliente', ['cliente' => 'joão']);

        $leo = Livewire::test(Leo::class)->set('input', 'o joão deve alguma coisa?')->call('send')->call('reply')
            ->assertSee('De qual você está falando?');

        $silva = Customer::query()->where('name', 'João Silva')->first();
        $leo->call('pickProfile', 1, $silva->id)
            ->assertSee('1 cobrança em aberto')
            ->assertSee('R$ 480,00');
    }

    public function test_customer_page_button_answers_without_using_ai(): void
    {
        [$customer] = $this->overdueCustomer('Carla Lima', 5);
        Http::fake();

        $this->get("http://{$this->tenant->subdomain}.ardesk.test/admin/leo?cliente={$customer->id}")
            ->assertOk()
            ->assertSee('Carla Lima')
            ->assertSee('1 cobrança em aberto');

        Http::assertNothingSent();
    }

    public function test_general_numbers_go_to_the_ai_without_customer_names(): void
    {
        $this->overdueCustomer('Maria Devedora', 40);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Você tem R$ 480,00 atrasado.']]], 'finishReason' => 'STOP']]])]);

        Livewire::test(Leo::class)->set('input', 'quanto tenho atrasado?')->call('send')->call('reply')
            ->assertSee('Você tem R$ 480,00 atrasado.');

        Http::assertSent(fn ($request) => str_contains(json_encode($request->data(), JSON_UNESCAPED_UNICODE), 'Atrasado (todas as datas): R$ 480,00')
            && ! str_contains(json_encode($request->data()), 'Maria'));
    }

    public function test_due_soon_lists_who_pays_this_week(): void
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Paulo Vence']);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'amount' => 300, 'status' => 'pendente', 'due_date' => now()->addDays(2)]);
        $this->fakeCall('vencimentos', ['periodo' => 'semana']);

        Livewire::test(Leo::class)->set('input', 'quem paga essa semana?')->call('send')->call('reply')
            ->assertSee('1 cobrança')
            ->assertSee('Paulo Vence')
            ->assertSee('R$ 300,00');
    }

    public function test_agenda_answers_any_date_weekday_and_week(): void
    {
        $this->withModules('scheduling');
        $prof = Professional::create(['name' => 'Ana', 'active' => true, 'working_hours' => []]);
        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 50, 'active' => true, 'position' => 1]);
        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Bruna Teste']);
        $day = now('America/Sao_Paulo')->startOfDay()->addDays(4)->setTime(15, 0);
        Appointment::query()->create(['customer_id' => $c->id, 'professional_id' => $prof->id, 'service_id' => $service->id, 'starts_at' => $day, 'ends_at' => $day->copy()->addMinutes(30), 'status' => 'confirmed']);

        // "Agendamentos do dia 18/11" -> a IA manda a data certa
        $this->fakeCall('agenda', ['dia' => $day->toDateString()]);
        Livewire::test(Leo::class)->set('input', 'agendamentos do dia '.$day->format('d/m'))->call('send')->call('reply')
            ->assertSee('1 horário')->assertSee('Bruna Teste')->assertDontSee('Nada marcado');

        // "seria quarta" -> dia da semana
        $weekday = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'][$day->dayOfWeek];
        $this->fakeCall('agenda', ['dia' => $weekday]);
        Livewire::test(Leo::class)->set('input', 'seria '.$weekday)->call('send')->call('reply')
            ->assertSee('Bruna Teste');

        // semana
        $this->fakeCall('agenda', ['dia' => 'hoje', 'periodo' => 'semana']);
        Livewire::test(Leo::class)->set('input', 'agenda da semana')->call('send')->call('reply')
            ->assertSee('1 horário')->assertSee('Bruna Teste');

        $this->assertSame($day->toDateString(), Leo::parseAgendaDay($day->format('d/m'))->toDateString());
        $this->assertSame(now('America/Sao_Paulo')->addDay()->toDateString(), Leo::parseAgendaDay('amanha')->toDateString());
    }
}
