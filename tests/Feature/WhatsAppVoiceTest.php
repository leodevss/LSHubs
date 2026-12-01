<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Support\TenantContext;
use App\Support\WhatsAppNotifier;
use App\Support\WhatsAppVoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Mockery;
use Tests\TestCase;

class WhatsAppVoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_greeting_follows_brazil_time(): void
    {
        // UTC -> Brasília é -3h
        $this->assertSame('Bom dia', WhatsAppVoice::greeting(Carbon::parse('2026-11-14 12:00:00', 'UTC'))); // 09h
        $this->assertSame('Boa tarde', WhatsAppVoice::greeting(Carbon::parse('2026-11-14 18:30:00', 'UTC'))); // 15h30
        $this->assertSame('Boa noite', WhatsAppVoice::greeting(Carbon::parse('2026-11-14 23:00:00', 'UTC'))); // 20h
        $this->assertSame('Boa noite', WhatsAppVoice::greeting(Carbon::parse('2026-11-14 05:00:00', 'UTC'))); // 02h
    }

    public function test_invoice_generated_message_sounds_like_a_conversation(): void
    {
        $this->travelTo(Carbon::parse('2026-11-14 13:00:00', 'UTC')); // 10h no Brasil
        $tenant = Tenant::factory()->create(['name' => 'Schappo Climatização']);

        $one = $tenant->renderInvoiceGeneratedMessage(['nome' => 'leonardo souza', 'quantidade' => 1, 'descricao' => 'Locação Split', 'valor' => '189,90', 'vencimento' => '20/11/2026', 'link' => 'https://x.test/area']);
        $this->assertStringStartsWith('Bom dia, Leonardo! Tudo bem? Aqui é o Léo, assistente virtual da Schappo Climatização.', $one);
        $this->assertStringContainsString('foi gerada uma cobrança no seu nome referente a *Locação Split*, no valor de *R$ 189,90*, com vencimento em *20/11/2026*.', $one);
        $this->assertStringContainsString('https://x.test/area', $one);

        $many = $tenant->renderInvoiceGeneratedMessage(['nome' => 'Ana', 'quantidade' => 6, 'descricao' => '', 'valor' => '150,00', 'vencimento' => '01/12/2026', 'link' => 'L']);
        $this->assertStringContainsString('foram geradas 6 cobranças no seu nome, de *R$ 150,00* cada. A primeira vence em *01/12/2026*.', $many);
    }

    public function test_old_default_saved_by_the_settings_screen_switches_to_the_new_voice(): void
    {
        $tenant = Tenant::factory()->create([
            'invoice_reminder_message' => 'Olá, {nome}! Sua cobrança de R$ {valor} {quando} ({vencimento}). Pague por aqui: {link}',
        ]);

        $msg = $tenant->renderInvoiceReminderMessage(['nome' => 'Bia', 'valor' => '50,00', 'quando' => 'vence *hoje*', 'vencimento' => '14/11/2026', 'link' => 'L']);
        $this->assertStringContainsString(', Bia! Tudo bem? Aqui é o Léo', $msg);
        $this->assertStringContainsString('Passando pra lembrar que sua cobrança de *R$ 50,00* vence *hoje*.', $msg);

        // Personalizado de verdade continua do jeito do lojista.
        $tenant->update(['invoice_reminder_message' => 'Oi {nome}, sua parcela de {valor} {quando}. {link}']);
        $this->assertSame('Oi Bia, sua parcela de 50,00 vence *hoje*. L', $tenant->fresh()->renderInvoiceReminderMessage(['nome' => 'Bia', 'valor' => '50,00', 'quando' => 'vence *hoje*', 'vencimento' => '14/11/2026', 'link' => 'L']));
    }

    public function test_overdue_invoices_get_one_collection_message_three_days_after_due(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Loja Teste']);
        TenantContext::set($tenant);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Carla Dias', 'phone' => '48999990000']);
        $late3 = Invoice::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'amount' => 300, 'status' => 'atrasado', 'due_date' => now()->subDays(3), 'description' => 'Mensalidade']);
        $old = Invoice::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'amount' => 999, 'status' => 'atrasado', 'due_date' => now()->subDays(40)]);

        $sent = [];
        $notifier = Mockery::mock(WhatsAppNotifier::class);
        $notifier->shouldReceive('send')->andReturnUsing(function ($t, $phone, $message) use (&$sent) { $sent[] = $message; });
        $this->app->instance(WhatsAppNotifier::class, $notifier);

        $this->artisan('app:send-invoice-reminders')->assertSuccessful();
        $this->artisan('app:send-invoice-reminders')->assertSuccessful(); // segunda rodada não repete

        $this->assertCount(1, $sent);
        $this->assertStringContainsString(', Carla! Tudo bem? Aqui é o Léo, assistente virtual da Loja Teste.', $sent[0]);
        $this->assertStringContainsString('Estou entrando em contato porque a sua cobrança de *R$ 300,00* (Mensalidade), que venceu em', $sent[0]);
        $this->assertNotNull($late3->fresh()->reminder_overdue_sent_at);
        $this->assertNull($old->fresh()->reminder_overdue_sent_at); // atraso antigo não recebe disparo em massa
    }
}
