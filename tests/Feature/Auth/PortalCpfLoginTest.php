<?php

namespace Tests\Feature\Auth;

use App\Livewire\Portal\Auth\CpfLogin;
use App\Models\Customer;
use App\Models\Tenant;
use App\Support\EvolutionApiClient;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * CPF sozinho não é segredo (vaza em nota fiscal, contrato, vazamento de
 * dados), então usá-lo como única credencial pra entrar na área do cliente
 * era uma falha de segurança real -- e uma questão de LGPD, já que o CPF em
 * si é dado pessoal e usá-lo como única prova de identidade é uma medida de
 * proteção fraca pros dados do cliente logado. Esses testes cobrem o
 * segundo fator via WhatsApp e o fallback pra quando o lojista ainda não
 * conectou o número (nesse caso, cai pro comportamento antigo, só CPF, pra
 * não travar o cliente por uma configuração que não é responsabilidade dele).
 */
class PortalCpfLoginTest extends TestCase
{
    use RefreshDatabase;

    private function whatsappConectado(?bool $enviaComSucesso = true): void
    {
        $this->mock(EvolutionApiClient::class, function ($mock) use ($enviaComSucesso) {
            $mock->shouldReceive('status')->andReturn(['state' => 'open']);

            if ($enviaComSucesso !== null) {
                $mock->shouldReceive('sendText')->andReturn($enviaComSucesso);
            }
        });
    }

    private function whatsappDesconectado(): void
    {
        $this->mock(EvolutionApiClient::class, function ($mock) {
            $mock->shouldReceive('status')->andReturn(['state' => 'close']);
        });
    }

    /**
     * Captura o código de 6 dígitos da mensagem que teria sido mandada, sem
     * bater HTTP de verdade. ArrayObject (não array puro) porque a closure
     * do mock só roda depois que este método já retornou -- um array
     * retornado por valor perderia as mutações feitas depois; o ArrayObject
     * é um handle compartilhado, então o teste enxerga as pushes da closure.
     */
    private function whatsappCapturandoCodigo(): \ArrayObject
    {
        $capturado = new \ArrayObject;

        $this->mock(EvolutionApiClient::class, function ($mock) use ($capturado) {
            $mock->shouldReceive('status')->andReturn(['state' => 'open']);
            $mock->shouldReceive('sendText')->andReturnUsing(function ($tenant, $phone, $text) use ($capturado) {
                preg_match('/\d{6}/', $text, $m);
                $capturado[] = $m[0] ?? null;

                return true;
            });
        });

        return $capturado;
    }

    public function test_customer_can_log_in_with_valid_cpf_via_the_whatsapp_code(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'cpf' => '52998224725', 'phone' => '48999991111']);

        TenantContext::set($tenant);
        $capturado = $this->whatsappCapturandoCodigo();

        $component = Livewire::test(CpfLogin::class)
            ->set('cpf', '529.982.247-25')
            ->call('solicitarCodigo');

        $component->assertSet('step', 'codigo');
        $this->assertFalse(Auth::guard('portal')->check());

        $component->set('codigo', $capturado[0])
            ->call('verificarCodigo')
            ->assertRedirect(route('portal.dashboard'));

        $this->assertTrue(Auth::guard('portal')->check());
        $this->assertTrue(Auth::guard('portal')->user()->is($customer));
    }

    public function test_cpf_belonging_to_another_tenant_does_not_authenticate(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        Customer::factory()->create(['tenant_id' => $tenantB->id, 'cpf' => '52998224725']);

        TenantContext::set($tenantA);

        Livewire::test(CpfLogin::class)
            ->set('cpf', '52998224725')
            ->call('solicitarCodigo')
            ->assertHasErrors('cpf');

        $this->assertFalse(Auth::guard('portal')->check());
    }

    public function test_unknown_cpf_is_rejected(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);

        Livewire::test(CpfLogin::class)
            ->set('cpf', '11144477735')
            ->call('solicitarCodigo')
            ->assertHasErrors('cpf');
    }

    public function test_wrong_code_does_not_log_in_and_increments_attempts(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'cpf' => '87641837030', 'phone' => '48999991111']);

        $this->whatsappConectado();

        $component = Livewire::test(CpfLogin::class)
            ->set('cpf', '87641837030')
            ->call('solicitarCodigo')
            ->set('codigo', '000000')
            ->call('verificarCodigo');

        $component->assertHasErrors('codigo');
        $this->assertFalse(Auth::guard('portal')->check());
        $this->assertSame(1, $customer->refresh()->login_otp_attempts);
    }

    public function test_code_stops_working_after_five_wrong_attempts_even_if_a_correct_one_is_tried_after(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'cpf' => '87641837030', 'phone' => '48999991111']);
        $codigoCerto = $customer->gerarCodigoLogin();

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($customer->verificarCodigoLogin('000000'));
        }

        $this->assertFalse($customer->verificarCodigoLogin($codigoCerto), 'Depois de 5 erros, nem o código certo deveria mais funcionar.');
    }

    public function test_expired_code_is_rejected(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $codigo = $customer->gerarCodigoLogin();

        $customer->forceFill(['login_otp_expires_at' => now()->subMinute()])->save();

        $this->assertFalse($customer->verificarCodigoLogin($codigo));
    }

    public function test_falls_back_to_cpf_only_login_when_tenant_whatsapp_is_not_connected(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'cpf' => '87641837030']);

        $this->whatsappDesconectado();

        Livewire::test(CpfLogin::class)
            ->set('cpf', '87641837030')
            ->call('solicitarCodigo');

        $this->assertTrue(Auth::guard('portal')->check());
        $this->assertTrue(Auth::guard('portal')->user()->is($customer));
    }

    public function test_blocks_login_when_whatsapp_is_connected_but_customer_has_no_phone_on_file(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);
        Customer::factory()->create(['tenant_id' => $tenant->id, 'cpf' => '87641837030', 'phone' => null]);

        $this->whatsappConectado();

        Livewire::test(CpfLogin::class)
            ->set('cpf', '87641837030')
            ->call('solicitarCodigo')
            ->assertHasErrors('cpf');

        $this->assertFalse(Auth::guard('portal')->check());
    }

    public function test_resend_issues_a_fresh_code_that_replaces_the_old_one(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'cpf' => '87641837030', 'phone' => '48999991111']);

        $capturado = $this->whatsappCapturandoCodigo();

        $component = Livewire::test(CpfLogin::class)
            ->set('cpf', '87641837030')
            ->call('solicitarCodigo');

        $primeiroCodigo = $capturado[0];

        $component->call('reenviarCodigo');
        $segundoCodigo = $capturado[1];

        $this->assertNotSame($primeiroCodigo, $segundoCodigo);

        // O código antigo não deve mais funcionar depois do reenvio.
        $component->set('codigo', $primeiroCodigo)->call('verificarCodigo')->assertHasErrors('codigo');
        $this->assertFalse(Auth::guard('portal')->check());

        $component->set('codigo', $segundoCodigo)->call('verificarCodigo');
        $this->assertTrue(Auth::guard('portal')->check());
        $this->assertTrue(Auth::guard('portal')->user()->is($customer));
    }
}
