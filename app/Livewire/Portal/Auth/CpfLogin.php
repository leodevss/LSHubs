<?php

namespace App\Livewire\Portal\Auth;

use App\Models\Customer;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class CpfLogin extends Component
{
    public string $cpf = '';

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

    public function login(): void
    {
        $this->validate([
            'cpf' => ['required', 'string'],
        ]);

        $cpf = preg_replace('/\D/', '', $this->cpf);

        // Rate limited per IP + per CPF attempted: CPF is not a secret (it
        // leaks in breaches, appears on documents/invoices), so possession
        // of a CPF number alone being sufficient to log in needs aggressive
        // throttling against enumeration. A real second factor (e.g. a
        // WhatsApp OTP) is a follow-up, not covered by this pass.
        $throttleKey = 'portal-login:'.$cpf.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError('cpf', 'Muitas tentativas. Tente novamente em alguns minutos.');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $customer = Customer::query()
            ->where('tenant_id', TenantContext::current()->id)
            ->where('cpf', $cpf)
            ->first();

        if (! $customer) {
            $this->addError('cpf', 'CPF não encontrado ou dados incorretos.');

            return;
        }

        RateLimiter::clear($throttleKey);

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
