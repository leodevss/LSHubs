<?php

namespace App\Livewire\Portal\Auth;

use App\Models\Customer;
use App\Models\Tenant;
use App\Support\EvolutionApiClient;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * CPF sozinho não é segredo -- aparece em nota fiscal, contrato, vazamento
 * de dados -- então deixar de ser suficiente pra entrar é uma questão de
 * segurança real (e de LGPD: o CPF em si é dado pessoal, e usá-lo como
 * única credencial de acesso é uma medida de proteção fraca pros dados
 * do cliente logado). O CPF continua identificando QUEM é, mas a prova de
 * identidade agora é um código de 6 dígitos mandado por WhatsApp -- um
 * segundo fator de verdade, reaproveitando a integração que já existe.
 *
 * Exceção: se o lojista ainda não conectou o WhatsApp da loja (Evolution
 * API), não tem como mandar o código -- nesse caso cai pro login só com
 * CPF (o comportamento de antes), pra não travar o cliente por uma
 * configuração que não é responsabilidade dele.
 */
#[Layout('layouts.portal', ['immersive' => true])]
class CpfLogin extends Component
{
    public string $cpf = '';

    /** Só o servidor muda a etapa e o cliente escolhido (o navegador não consegue). */
    #[Locked]
    public string $step = 'cpf';

    public string $codigo = '';

    #[Locked]
    public ?int $customerId = null;

    public bool $showCreateForm = false;

    public string $createFirstName = '';

    public string $createLastName = '';

    public string $createPhone = '';

    public string $createCpf = '';

    public ?string $justCreatedName = null;

    public function openLoginForm(): void
    {
        $this->showCreateForm = false;
        $this->justCreatedName = null;
        $this->resetErrorBag();
    }

    public function openCreateForm(): void
    {
        $this->showCreateForm = true;
        $this->justCreatedName = null;
        $this->resetErrorBag();
    }

    public function createAccount(): void
    {
        $this->validate([
            'createFirstName' => ['required', 'string', 'max:255'],
            'createLastName' => ['required', 'string', 'max:255'],
            'createPhone' => ['required', 'string', 'max:30'],
            'createCpf' => ['required', 'string'],
        ], [], [
            'createFirstName' => 'nome',
            'createLastName' => 'sobrenome',
            'createPhone' => 'telefone',
            'createCpf' => 'CPF',
        ]);

        $cpf = preg_replace('/\D/', '', $this->createCpf);

        if (strlen($cpf) !== 11) {
            $this->addError('createCpf', 'CPF deve ter 11 dígitos.');

            return;
        }

        $exists = Customer::query()
            ->where('tenant_id', TenantContext::current()->id)
            ->where('cpf', $cpf)
            ->exists();

        if ($exists) {
            $this->addError('createCpf', 'Esse CPF já tem uma conta. Digite-o abaixo pra entrar.');

            return;
        }

        $fullName = trim("{$this->createFirstName} {$this->createLastName}");

        Customer::query()->create([
            'name' => $fullName,
            'phone' => preg_replace('/\D/', '', $this->createPhone),
            'cpf' => $cpf,
        ]);

        $this->justCreatedName = $this->createFirstName;
        // Formatted (not raw digits) so the login field below shows it the
        // same way x-mask would've formatted it if the visitor had typed it
        // -- x-mask only reformats on input events, not on a value it's
        // handed programmatically.
        $this->cpf = preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf);
        $this->showCreateForm = false;
        $this->reset('createFirstName', 'createLastName', 'createPhone', 'createCpf');
    }

    /** Passo 1: acha o CPF e, se der, dispara o código por WhatsApp. */
    public function solicitarCodigo(): void
    {
        $this->validate(['cpf' => ['required', 'string']]);

        $cpf = preg_replace('/\D/', '', $this->cpf);

        // Rate limited per IP + per CPF attempted: possession of a CPF
        // number alone identifying an account needs aggressive throttling
        // against enumeration (trying CPFs to find which ones exist).
        $throttleKey = 'portal-login:'.$cpf.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError('cpf', 'Muitas tentativas. Tente novamente em alguns minutos.');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $tenant = TenantContext::current();

        $customer = Customer::query()
            ->where('tenant_id', $tenant->id)
            ->where('cpf', $cpf)
            ->first();

        if (! $customer) {
            $this->addError('cpf', 'CPF não encontrado ou dados incorretos.');

            return;
        }

        RateLimiter::clear($throttleKey);

        if (! $this->whatsappConectado($tenant)) {
            $this->entrarComo($customer);

            return;
        }

        if (! $customer->phone) {
            $this->addError('cpf', 'Sua conta não tem um WhatsApp cadastrado pra receber o código de acesso. Fale com a loja pra atualizar seu telefone.');

            return;
        }

        $codigo = $customer->gerarCodigoLogin();

        // Síncrono (não pela fila) de propósito -- login é uma ação que a
        // pessoa fica esperando na tela, e a fila só é drenada a cada
        // minuto (ver routes/console.php), o que deixaria o código
        // chegando até 1 minuto depois. Pro fluxo de agendamento isso é
        // aceitável; pra um código de acesso, não.
        $enviado = app(EvolutionApiClient::class)->sendText(
            $tenant,
            $customer->phone,
            "Seu código de acesso é: {$codigo}\n\nVálido por 10 minutos. Não compartilhe esse código com ninguém."
        );

        if (! $enviado) {
            $this->addError('cpf', 'Não consegui te mandar o código agora. Tenta de novo em instantes.');

            return;
        }

        $this->customerId = $customer->id;
        $this->step = 'codigo';
        $this->resetErrorBag();
    }

    /** Passo 2: confere o código de 6 dígitos e loga. */
    public function verificarCodigo(): void
    {
        $this->validate(['codigo' => ['required', 'string']]);

        $customer = $this->customerId ? Customer::query()->find($this->customerId) : null;

        if (! $customer || ! $customer->verificarCodigoLogin(preg_replace('/\D/', '', $this->codigo))) {
            $this->addError('codigo', 'Código incorreto ou expirado.');

            return;
        }

        $this->entrarComo($customer);
    }

    /** Gera e manda um código novo, sem precisar digitar o CPF de novo. */
    public function reenviarCodigo(): void
    {
        $customer = $this->customerId ? Customer::query()->find($this->customerId) : null;

        if (! $customer || ! $customer->phone) {
            $this->voltar();

            return;
        }

        $throttleKey = 'portal-otp-resend:'.$customer->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $this->addError('codigo', 'Aguarda um pouco antes de pedir outro código.');

            return;
        }

        RateLimiter::hit($throttleKey, 600);

        $codigo = $customer->gerarCodigoLogin();

        app(EvolutionApiClient::class)->sendText(
            TenantContext::current(),
            $customer->phone,
            "Seu novo código de acesso é: {$codigo}\n\nVálido por 10 minutos. Não compartilhe esse código com ninguém."
        );

        $this->codigo = '';
        $this->resetErrorBag();
    }

    /** Volta pro passo 1 -- ex.: digitou o CPF errado. */
    public function voltar(): void
    {
        $this->step = 'cpf';
        $this->codigo = '';
        $this->customerId = null;
        $this->resetErrorBag();
    }

    private function whatsappConectado(Tenant $tenant): bool
    {
        $status = app(EvolutionApiClient::class)->status($tenant);

        return ($status['state'] ?? null) === 'open';
    }

    private function entrarComo(Customer $customer): void
    {
        Auth::guard('portal')->login($customer);
        session()->regenerate();

        // Honor a deep link (e.g. a WhatsApp payment reminder pointing at a
        // specific invoice) that bounced the guest here -- Laravel stores it
        // in 'url.intended' when the auth:portal middleware redirects an
        // unauthenticated visitor to this page.
        $this->redirect(session()->pull('url.intended', route('portal.dashboard')), navigate: true);
    }

    public function render()
    {
        return view('livewire.portal.auth.cpf-login', [
            'theme' => HubTheme::current(),
        ]);
    }
}
