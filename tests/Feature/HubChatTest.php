<?php

namespace Tests\Feature;

use App\Livewire\Portal\HubChat;
use App\Models\Customer;
use App\Models\HubChatMessage;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Support\PiiRedactor;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class HubChatTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        config(['assistente.gemini.key' => 'test-key']);
        Cache::flush();

        $this->tenant = Tenant::factory()->create([
            'hub_assistant_enabled' => true,
            'whatsapp_sender_number' => '(49) 99999-0000',
        ]);
        TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => 'invoicing']);
        TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => 'scheduling']);
        TenantContext::set($this->tenant->fresh());
    }

    private static function textReply(string $text): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => $text]]], 'finishReason' => 'STOP']]];
    }

    private static function callReply(string $name, array $args = []): array
    {
        return ['candidates' => [['content' => ['parts' => [['functionCall' => ['name' => $name, 'args' => (object) $args]]]], 'finishReason' => 'STOP']]];
    }

    private function fakeGemini(array ...$responses): void
    {
        $sequence = Http::sequence();
        foreach ($responses as $r) {
            $sequence->push($r);
        }
        Http::fake(['generativelanguage.googleapis.com/*' => $sequence]);
    }

    private function customerWithInvoices(): Customer
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Leonardo Souza', 'cpf' => '52998224725', 'phone' => '(49) 98877-1234', 'active' => true]);
        $other = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'amount' => 321.45, 'status' => 'atrasado', 'due_date' => now()->subDays(10)]);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'amount' => 5.00, 'status' => 'pago', 'description' => 'sua compra', 'due_date' => now()->subMonth(), 'paid_at' => '2026-09-30 10:00:00']);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'amount' => 80.00, 'status' => 'pago', 'due_date' => now()->subMonths(3), 'paid_at' => '2026-07-10 10:00:00']);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $other->id, 'amount' => 777.77, 'status' => 'pendente']);

        return $customer;
    }

    /** Faz a validação CPF + 4 dígitos numa conversa em andamento. */
    private function verify($chat)
    {
        return $chat->set('input', '529.982.247-25')->call('send')
            ->set('input', '1234')->call('send');
    }

    public function test_hub_shows_chat_only_when_enabled(): void
    {
        $this->get("http://{$this->tenant->subdomain}.ardesk.test/")
            ->assertOk()->assertSeeLivewire(HubChat::class)
            ->assertSee('id="hub-chat-input"', false);

        $this->tenant->update(['hub_assistant_enabled' => false]);
        TenantContext::set($this->tenant->fresh());

        $this->get("http://{$this->tenant->subdomain}.ardesk.test/")
            ->assertOk()->assertDontSeeLivewire(HubChat::class);
    }

    public function test_store_question_is_answered_with_public_store_data_and_action_button(): void
    {
        Service::create(['name' => 'Higienização de split', 'price' => 180, 'duration_minutes' => 60, 'active' => true, 'position' => 1]);
        $this->fakeGemini(self::textReply('Fazemos **higienização de split** por R$ 180,00. [[agendar]]'));

        Livewire::test(HubChat::class)
            ->set('input', 'Vocês limpam ar condicionado?')
            ->call('send')
            ->call('reply')
            ->assertSeeHtml('<strong>higienização de split</strong>')
            ->assertSee('Marcar horário');

        Http::assertSent(fn ($request) => str_contains($request->data()['systemInstruction']['parts'][0]['text'], 'Higienização de split — R$ 180,00')
            && ! empty($request->data()['tools']));
    }

    public function test_last_paid_invoice_question_is_answered_after_verification(): void
    {
        $this->customerWithInvoices();
        $this->fakeGemini(self::callReply('ultimo_pagamento'));

        $chat = Livewire::test(HubChat::class)
            ->set('input', 'qual foi a ultima fatura que paguei')
            ->call('send')->call('reply')
            ->assertSee('por favor me informe o seu')
            ->assertSet('verifyStep', 'cpf');

        $this->verify($chat)
            ->assertSee('Pronto, Leonardo, confirmei que é você.')
            ->assertSee('Sua última fatura paga foi de')
            ->assertSee('R$ 5,00')
            ->assertSee('(sua compra), paga em')
            ->assertSee('30/09/2026')
            ->assertDontSee('Nenhuma cobrança em aberto')
            ->assertDontSee('R$ 777,77');

        Http::assertSentCount(1); // a validação não chama a IA
    }

    public function test_conversation_keeps_flowing_with_follow_up_questions(): void
    {
        $customer = $this->customerWithInvoices();
        Auth::guard('portal')->login($customer);

        $this->fakeGemini(
            self::callReply('ultimo_pagamento'),
            self::callReply('historico_pagamentos', ['quantidade' => 5]),
            self::callReply('cobrancas_em_aberto'),
            self::textReply('Por nada! Precisando é só chamar. 😉'),
        );

        Livewire::test(HubChat::class)
            ->set('input', 'qual foi a ultima fatura que paguei?')->call('send')->call('reply')
            ->assertSee('Sua última fatura paga foi de')
            ->set('input', 'e as anteriores?')->call('send')->call('reply')
            ->assertSee('você já pagou')
            ->assertSee('R$ 85,00')
            ->set('input', 'e tem alguma coisa em aberto?')->call('send')->call('reply')
            ->assertSee('1 cobrança em aberto')
            ->assertSee('R$ 321,45')
            ->set('input', 'valeu!')->call('send')->call('reply')
            ->assertSee('Por nada');

        // A IA recebe só resumos do que foi mostrado -- nenhum valor/data/nome do cliente.
        Http::assertSent(function ($request) {
            $contents = json_encode($request->data()['contents'], JSON_UNESCAPED_UNICODE);

            return ! str_contains($contents, '5,00') && ! str_contains($contents, '321,45')
                && ! str_contains($contents, '30/09/2026') && ! str_contains($contents, 'Leonardo');
        });
        Http::assertSent(fn ($request) => str_contains(json_encode($request->data()['contents'], JSON_UNESCAPED_UNICODE), 'Mostrei ao cliente o último pagamento'));
    }

    public function test_wrong_phone_digits_never_show_data_and_lock_after_three_failures(): void
    {
        $this->customerWithInvoices();
        $this->fakeGemini(...array_fill(0, 4, self::callReply('cobrancas_em_aberto')));

        $chat = Livewire::test(HubChat::class);

        foreach (range(1, 3) as $_) {
            $chat->set('input', 'tenho boleto em aberto?')->call('send')->call('reply')
                ->set('input', '52998224725')->call('send')
                ->set('input', '9999')->call('send')
                ->assertSee('Não consegui confirmar seus dados')
                ->assertDontSee('R$ 321,45');
        }

        $chat->set('input', 'tenho boleto em aberto?')->call('send')->call('reply')
            ->assertSee('verificação está pausada')
            ->assertSet('verifyStep', '');
    }

    public function test_unknown_cpf_gets_the_same_generic_answer(): void
    {
        $this->fakeGemini(self::callReply('cobrancas_em_aberto'));

        Livewire::test(HubChat::class)
            ->set('input', 'segunda via do boleto')->call('send')->call('reply')
            ->set('input', '11144477735')->call('send')
            ->assertSee('4 últimos dígitos do telefone')
            ->set('input', '1234')->call('send')
            ->assertSee('Não consegui confirmar seus dados');
    }

    public function test_changing_subject_during_verification_cancels_it(): void
    {
        $this->fakeGemini(self::callReply('cobrancas_em_aberto'), self::textReply('Fazemos sim!'));

        Livewire::test(HubChat::class)
            ->set('input', 'tenho cobrança em aberto?')->call('send')->call('reply')
            ->assertSet('verifyStep', 'cpf')
            ->set('input', 'deixa pra lá, vocês fazem instalação?')->call('send')
            ->assertSet('verifyStep', '')
            ->call('reply')
            ->assertSee('Fazemos sim!');
    }

    public function test_contract_question_shows_remaining_time(): void
    {
        TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => 'contract']);
        TenantContext::set($this->tenant->fresh());
        $customer = $this->customerWithInvoices();
        $customer->update(['contract_started_at' => now()->subMonths(2), 'contract_ends_at' => now()->addDays(40)->startOfDay()]);
        $this->fakeGemini(self::callReply('contrato'));

        $this->verify(Livewire::test(HubChat::class)
            ->set('input', 'quanto tempo tenho de contrato?')->call('send')->call('reply'))
            ->assertSee('Faltam')
            ->assertSee('40 dias');
    }

    public function test_without_ai_obvious_billing_question_still_works(): void
    {
        config(['assistente.gemini.key' => null]);
        Http::fake();
        $this->customerWithInvoices();

        $this->verify(Livewire::test(HubChat::class)
            ->set('input', 'tenho boleto em aberto?')->call('send')->call('reply'))
            ->assertSee('R$ 321,45');

        Http::assertNothingSent();
    }

    public function test_personal_data_is_redacted_before_reaching_the_ai(): void
    {
        $this->fakeGemini(self::textReply('Certo!'));

        Livewire::test(HubChat::class)
            ->set('input', 'meu cpf é 123.456.789-09 e meu zap (49) 99988-7766, email joao@x.com')
            ->call('send')
            ->call('reply');

        Http::assertSent(function ($request) {
            $sent = json_encode($request->data()['contents'], JSON_UNESCAPED_UNICODE);

            return ! str_contains($sent, '123.456.789-09') && ! str_contains($sent, '99988-7766') && ! str_contains($sent, 'joao@x.com');
        });
    }

    public function test_redactor_patterns(): void
    {
        $this->assertSame('cpf [documento removido]', PiiRedactor::redact('cpf 12345678909'));
        $this->assertStringNotContainsString('49999887766', PiiRedactor::redact('tel 49999887766'));
        $this->assertSame('tel [telefone removido]', PiiRedactor::redact('tel (49) 99988-7766'));
        $this->assertSame('cartão [número removido]', PiiRedactor::redact('cartão 4111 1111 1111 1111'));
        $this->assertSame('ar de 12000 BTUs por R$ 1.399,00', PiiRedactor::redact('ar de 12000 BTUs por R$ 1.399,00'));
    }

    public function test_identified_customer_conversation_is_remembered_next_time(): void
    {
        $customer = $this->customerWithInvoices();
        $this->fakeGemini(self::textReply('Instalamos sim! Quer marcar? [[agendar]]'));

        $this->verify(Livewire::test(HubChat::class)->call('identify')->assertSet('verifyStep', 'cpf'))
            ->assertSee('Como posso te ajudar hoje?')
            ->set('input', 'vocês instalam ar split 12000?')->call('send')->call('reply')
            ->assertSee('Instalamos sim!');

        $this->assertSame(2, HubChatMessage::query()->where('customer_id', $customer->id)->count());

        session()->flush();

        $this->verify(Livewire::test(HubChat::class)->call('identify'))
            ->assertSee('Suas conversas anteriores')
            ->assertSee('Da última vez você me perguntou sobre')
            ->assertSee('vocês instalam ar split 12000?');
    }

    public function test_conversation_survives_page_reload(): void
    {
        $this->fakeGemini(self::textReply('Resposta da loja'));

        Livewire::test(HubChat::class)->set('input', 'oi, tudo bem?')->call('send')->call('reply');

        Livewire::test(HubChat::class)
            ->assertSee('oi, tudo bem?')
            ->assertSee('Resposta da loja')
            ->assertSee('Continuar conversa');
    }

    public function test_answers_are_hidden_again_when_verification_expires(): void
    {
        $this->customerWithInvoices();
        $this->fakeGemini(self::callReply('ultimo_pagamento'));

        $this->verify(Livewire::test(HubChat::class)
            ->set('input', 'qual meu último pagamento?')->call('send')->call('reply'))
            ->assertSee('R$ 5,00');

        $this->travel(20)->minutes();

        Livewire::test(HubChat::class)
            ->assertDontSee('R$ 5,00')
            ->assertSee('Por segurança isso ficou oculto');
    }

    public function test_stored_history_has_personal_data_redacted(): void
    {
        $customer = $this->customerWithInvoices();
        $this->fakeGemini(self::textReply('Ok!'));

        $this->verify(Livewire::test(HubChat::class)->call('identify'))
            ->set('input', 'meu email novo é joao@x.com')->call('send')->call('reply');

        $this->assertStringNotContainsString('joao@x.com', HubChatMessage::query()->where('customer_id', $customer->id)->where('role', 'user')->value('text'));
    }

    public function test_showcase_catalog_still_tells_ai_the_real_prices(): void
    {
        TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => 'catalog']);
        $this->tenant->update(['catalog_show_prices' => false]);
        TenantContext::set($this->tenant->fresh());
        Product::create(['name' => 'Ar Springer 9000 BTUs', 'price' => 999.90, 'hide_price' => false, 'active' => true, 'position' => 1]);
        Product::create(['name' => 'Ar Inverter 24000', 'price' => 4000, 'hide_price' => true, 'active' => true, 'position' => 2]);
        $this->fakeGemini(self::textReply('Temos sim!'));

        Livewire::test(HubChat::class)->set('input', 'quanto custa o de 9000?')->call('send')->call('reply');

        Http::assertSent(function ($request) {
            $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

            return str_contains($prompt, 'Ar Springer 9000 BTUs — R$ 999,90') && str_contains($prompt, 'Ar Inverter 24000 — preço sob consulta');
        });
    }

    public function test_published_guides_and_hours_feed_the_answers_with_a_read_button(): void
    {
        $guide = \App\Models\PortfolioItem::create(['title' => 'Locação de Ar — Como Funciona', 'active' => true, 'position' => 0,
            'description' => "Valores:\n• 12.000 BTUs: R$ 189,90\n\nTaxa de adesão:\n• Igual à primeira mensalidade."]);
        \App\Models\PortfolioItem::create(['title' => 'Rascunho oculto', 'active' => false, 'position' => 1, 'description' => str_repeat('segredo ', 20)]);
        \App\Models\Professional::create(['name' => 'Ana', 'active' => true, 'working_hours' => collect(['mon', 'tue', 'wed', 'thu', 'fri'])
            ->mapWithKeys(fn ($d) => [$d => ['open' => '08:00', 'close' => '18:00']])->all()]);
        $this->fakeGemini(self::textReply("O de 12 mil sai **R$ 189,90/mês**, e a adesão é igual à 1ª mensalidade. [[guia_{$guide->id}]] [[guia_999]]"));

        Livewire::test(HubChat::class)
            ->assertSee('Tirar uma dúvida')
            ->set('input', 'quanto é o aluguel de 12 mil?')
            ->call('send')
            ->call('reply')
            ->assertSeeHtml('<strong>R$ 189,90/mês</strong>')
            ->assertSee('Ler: Locação de Ar')
            ->assertSee('?ver='.$guide->id);

        Http::assertSent(function ($request) {
            $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

            return str_contains($prompt, '12.000 BTUs: R$ 189,90')
                && str_contains($prompt, 'Seg a Sex: 08:00 às 18:00; Sáb a Dom: fechado')
                && ! str_contains($prompt, 'segredo');
        });
    }

    public function test_general_doubt_is_answered_without_asking_for_cpf(): void
    {
        TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => 'contract']);
        TenantContext::set($this->tenant->fresh());
        // A IA confunde a dúvida com pedido de dado do cliente; o sistema refaz sem consulta.
        $this->fakeGemini(self::callReply('contrato'), self::textReply('Sim, a multa por cancelamento é de 30% das mensalidades restantes.'));

        Livewire::test(HubChat::class)
            ->set('input', 'tem multa se cancelar o contrato?')
            ->call('send')->call('reply')
            ->assertSee('multa por cancelamento')
            ->assertDontSee('por favor me informe o seu')
            ->assertSet('verifyStep', '');

        Http::assertSentCount(2);
    }

    public function test_own_bill_question_still_asks_for_identification(): void
    {
        $this->customerWithInvoices();
        $this->fakeGemini(self::callReply('cobrancas_em_aberto'));

        Livewire::test(HubChat::class)
            ->set('input', 'quero a segunda via do meu boleto')
            ->call('send')->call('reply')
            ->assertSee('por favor me informe o seu')
            ->assertSet('verifyStep', 'cpf');
    }

    public function test_which_air_conditioner_question_offers_the_environment_helper(): void
    {
        TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => 'catalog']);
        TenantContext::set($this->tenant->fresh());
        \App\Models\Product::create(['name' => 'Ar Split 12000 Btus', 'price' => 1999, 'stock_quantity' => 1, 'active' => true]);
        $this->fakeGemini(self::textReply('Depende do tamanho e do sol do ambiente. [[ambiente]]'));

        Livewire::test(HubChat::class)
            ->set('input', 'qual ar serve pro meu quarto?')
            ->call('send')->call('reply')
            ->assertSee('Descobrir o ideal pro meu ambiente')
            ->assertSee('catalogo?leo=ambiente', false);
    }

    public function test_happy_customer_is_invited_to_review_with_the_reward(): void
    {
        $this->tenant->update(['reviews_enabled' => true, 'review_reward' => '10% de desconto']);
        TenantContext::set($this->tenant->fresh());
        $this->fakeGemini(self::textReply('Que bom que gostou! Avalie a gente e ganhe 10% de desconto. [[avaliar]]'));

        Livewire::test(HubChat::class)
            ->set('input', 'ficou ótimo o serviço, obrigado!')
            ->call('send')->call('reply')
            ->assertSee('Avaliar e ganhar presente')
            ->assertSee('?avaliar=1&amp;de=chat', false);

        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains(json_encode($r->data(), JSON_UNESCAPED_UNICODE), 'quem avalia ganha: 10% de desconto'));
    }

    /** Serviço + profissional que atende todos os dias das 8h às 18h. */
    private function bookableSetup(): array
    {
        $service = \App\Models\Service::create(['name' => 'Limpeza de split', 'duration_minutes' => 60, 'price' => 180, 'active' => true, 'position' => 0]);
        \App\Models\Service::create(['name' => 'Instalação', 'duration_minutes' => 120, 'price' => 450, 'active' => true, 'position' => 1]);
        $hours = collect(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])->mapWithKeys(fn ($d) => [$d => ['open' => '08:00', 'close' => '18:00']])->all();
        $pro = \App\Models\Professional::create(['name' => 'Bruno Técnico', 'working_hours' => $hours, 'active' => true, 'position' => 0]);

        return [$service, $pro];
    }

    public function test_leo_books_an_appointment_in_the_chat_and_confirms_on_whatsapp(): void
    {
        \Illuminate\Support\Facades\Bus::fake();
        [$service, $pro] = $this->bookableSetup();
        $tomorrow = now()->addDay()->toDateString();
        $this->fakeGemini(self::callReply('agendar', ['servico' => 'limpeza', 'data' => $tomorrow, 'hora' => '14:00']));

        $chat = Livewire::test(HubChat::class)
            ->set('input', 'quero agendar uma limpeza amanhã às 14h')
            ->call('send')->call('reply')
            ->assertSee('Vamos marcar seu horário')
            ->assertSee('Limpeza de split')
            ->assertSee('Bruno Técnico')
            ->assertSee('às 14:00')
            ->assertSee('Pra confirmar, me diz quem é você');

        $index = collect($chat->get('messages'))->search(fn ($m) => isset($m['booking']));
        $this->assertSame($service->id, $chat->get('messages')[$index]['booking']['service']);
        $this->assertSame($tomorrow.' 14:00:00', $chat->get('messages')[$index]['booking']['slot']);

        $chat->call('bookingConfirm', $index)->assertHasErrors(['bookingName', 'bookingPhone', 'bookingCpf']);

        $chat->set('bookingName', 'Mariana Lopes')->set('bookingPhone', '(48) 98877-6655')->set('bookingCpf', '529.982.247-25')
            ->call('bookingConfirm', $index)
            ->assertHasNoErrors()
            ->assertSee('Agendado!')
            ->assertSee('Mandei a confirmação no seu WhatsApp');

        $appointment = \App\Models\Appointment::query()->with('customer')->first();
        $this->assertSame($tomorrow.' 14:00:00', $appointment->starts_at->toDateTimeString());
        $this->assertSame('Mariana Lopes', $appointment->customer->name);
        $this->assertSame('48988776655', $appointment->customer->phone);
        \Illuminate\Support\Facades\Bus::assertDispatched(\App\Jobs\SendWhatsAppMessage::class);

        // Nome, telefone e CPF nunca chegam na IA.
        // Pedido claro de agendar nem passa pela IA; e nada com nome/CPF do cliente vai pra ela.
        Http::assertNotSent(fn ($r) => str_contains(json_encode($r->data()), 'Mariana') || str_contains(json_encode($r->data()), '52998224725'));
    }

    public function test_booking_card_walks_through_service_professional_day_and_time(): void
    {
        \Illuminate\Support\Facades\Bus::fake();
        [$service, $pro] = $this->bookableSetup();
        \App\Models\Professional::create(['name' => 'Carla', 'working_hours' => $pro->working_hours, 'active' => true, 'position' => 1]);
        $this->fakeGemini(self::callReply('agendar'));

        $chat = Livewire::test(HubChat::class)->set('input', 'quero marcar um horário')->call('send')->call('reply')
            ->assertSee('Qual serviço?');
        $index = collect($chat->get('messages'))->search(fn ($m) => isset($m['booking']));

        $chat->call('bookingSet', $index, 'service', (string) $service->id)->assertSee('Com quem?')->assertSee('Carla')
            ->call('bookingSet', $index, 'professional', (string) $pro->id)->assertSee('Qual dia?')->assertSee('Qual horário?');

        $slot = now()->addDays(2)->setTime(9, 0)->toDateTimeString();
        $chat->call('bookingSet', $index, 'slot', $slot)->assertSee('às 09:00');

        // Alguém pegou o horário no meio do caminho.
        \App\Models\Appointment::query()->create(['customer_id' => Customer::factory()->create(['tenant_id' => $this->tenant->id])->id, 'professional_id' => $pro->id, 'service_id' => $service->id, 'starts_at' => $slot, 'ends_at' => now()->addDays(2)->setTime(10, 0), 'status' => 'confirmed']);
        $chat->set('bookingName', 'Joao Pedro')->set('bookingPhone', '48988776600')->set('bookingCpf', '11144477735')
            ->call('bookingConfirm', $index)->assertSee('Esse horário acabou de ser reservado');
    }

    public function test_logged_in_customer_books_without_typing_their_data(): void
    {
        \Illuminate\Support\Facades\Bus::fake();
        [$service, $pro] = $this->bookableSetup();
        $customer = $this->customerWithInvoices();
        $this->actingAs($customer, 'portal');
        $this->fakeGemini(self::callReply('agendar', ['servico' => 'instalação', 'data' => now()->addDay()->toDateString(), 'hora' => '10:00']));

        $chat = Livewire::test(HubChat::class)->set('input', 'agenda uma instalação amanhã 10h')->call('send')->call('reply')
            ->assertSee('Vou marcar no nome de');
        $index = collect($chat->get('messages'))->search(fn ($m) => isset($m['booking']));

        $chat->call('bookingConfirm', $index)->assertSee('Agendado!');
        $this->assertSame($customer->id, \App\Models\Appointment::query()->first()->customer_id);
    }

    public function test_without_ai_asking_to_schedule_still_opens_the_booking_card(): void
    {
        $this->bookableSetup();
        config(['assistente.gemini.key' => null]);
        Http::fake();

        Livewire::test(HubChat::class)->set('input', 'quero agendar')->call('send')->call('reply')
            ->assertSee('Vamos marcar seu horário')
            ->assertSee('Qual serviço?');
    }

    public function test_asking_for_a_free_slot_opens_the_card_even_if_ai_only_answers_in_text(): void
    {
        $this->bookableSetup();
        \App\Models\Service::create(['name' => 'Barba', 'duration_minutes' => 30, 'price' => 30, 'active' => true, 'position' => 2]);
        // Pedido de horário abre o cartão sem passar pela IA; só a 2ª pergunta usa a IA.
        $this->fakeGemini(self::textReply('Abrimos das 8h às 18h.'));

        $chat = Livewire::test(HubChat::class)->set('input', 'tem horário pra barba sexta de manhã?')->call('send')->call('reply')
            ->assertSee('Vamos marcar seu horário');
        $state = collect($chat->get('messages'))->firstWhere('booking')['booking'];
        $this->assertSame('Barba', \App\Models\Service::find($state['service'])->name);
        $this->assertSame(5, \Illuminate\Support\Carbon::parse($state['date'])->dayOfWeek); // sexta

        // Pergunta de horário de funcionamento não abre agendamento.
        Livewire::test(HubChat::class)->call('clear')->set('input', 'que horas vocês abrem?')->call('send')->call('reply')
            ->assertSee('Abrimos das 8h às 18h.')->assertDontSee('Vamos marcar seu horário');
    }

    public function test_asking_to_book_opens_the_agenda_even_if_ai_picks_a_payment_function(): void
    {
        $this->bookableSetup();
        // Já aconteceu: "quero agendar meu horário" -> IA escolheu o último pagamento,
        // o chat pediu CPF + telefone e no fim mostrou pagamento em vez de agendar.
        $this->fakeGemini(self::callReply('ultimo_pagamento'));

        Livewire::test(HubChat::class)->set('input', 'quero agendar meu horário')->call('send')->call('reply')
            ->assertSee('Vamos marcar seu horário')
            ->assertDontSee('CPF')
            ->assertSet('verifyStep', '');
    }

    public function test_my_appointments_is_still_a_private_question(): void
    {
        $this->bookableSetup();
        $this->fakeGemini(self::callReply('meus_agendamentos'));

        Livewire::test(HubChat::class)->set('input', 'Quais são os meus horários marcados?')->call('send')->call('reply')
            ->assertDontSee('Vamos marcar seu horário');
    }

    public function test_saying_yes_after_the_agenda_offer_opens_it_in_the_chat(): void
    {
        $this->bookableSetup();
        // 1ª resposta oferece a agenda; no "sim", a IA manda só o botão [[agendar]]
        $this->fakeGemini(
            self::textReply("Abrimos de segunda a sexta, das 08:00 às 18:00.\n\nQuer que eu abra a nossa agenda pra você marcar um horário?"),
            self::textReply('[[agendar]]'),
        );

        Livewire::test(HubChat::class)
            ->set('input', 'que horas voces abrem')->call('send')->call('reply')
            ->assertDontSee('Vamos marcar seu horário')
            ->set('input', 'sim')->call('send')->call('reply')
            ->assertSee('Vamos marcar seu horário');
    }

    public function test_plain_yes_without_an_offer_does_not_open_the_agenda(): void
    {
        $this->bookableSetup();
        $this->fakeGemini(self::textReply('A limpeza leva cerca de 1 hora. Mais alguma dúvida?'), self::textReply('Beleza! Qualquer coisa é só chamar.'));

        Livewire::test(HubChat::class)
            ->set('input', 'quanto tempo demora a limpeza')->call('send')->call('reply')
            ->set('input', 'sim')->call('send')->call('reply')
            ->assertDontSee('Vamos marcar seu horário');
    }
}
