<?php

namespace App\Livewire\Admin\Profile;

use App\Support\PlatformBillingClient;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Edit extends Component
{
    public string $name = '';

    public string $email = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public string $documentNumber = '';

    public string $stateRegistration = '';

    public string $letterheadAddress = '';

    public ?string $paymentLink = null;

    public ?string $billingError = null;

    public bool $billingErrorIsMissingDocument = false;

    public function mount(): void
    {
        $user = Auth::guard('admin')->user();

        $this->name = $user->name;
        $this->email = $user->email;

        $tenant = TenantContext::current();
        $this->documentNumber = (string) $tenant->document_number;
        $this->stateRegistration = (string) $tenant->state_registration;
        $this->letterheadAddress = (string) $tenant->letterhead_address;
    }

    public function saveProfile(): void
    {
        $user = Auth::guard('admin')->user();

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
        ]);

        $user->update([
            'name' => $this->name,
            'email' => $this->email,
        ]);

        $this->dispatch('profile-saved');
    }

    public function updatePassword(): void
    {
        $user = Auth::guard('admin')->user();

        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', 'Senha atual incorreta.');

            return;
        }

        $user->update(['password' => $this->newPassword]);

        $this->reset('currentPassword', 'newPassword', 'newPassword_confirmation');
        $this->dispatch('password-updated');
    }

    public function saveCompany(): void
    {
        $this->validate([
            'documentNumber' => ['nullable', 'string', 'max:32'],
            'stateRegistration' => ['nullable', 'string', 'max:32'],
            'letterheadAddress' => ['nullable', 'string', 'max:255'],
        ]);

        TenantContext::current()->update([
            'document_number' => $this->documentNumber ?: null,
            'state_registration' => $this->stateRegistration ?: null,
            'letterhead_address' => $this->letterheadAddress ?: null,
        ]);

        $this->dispatch('company-saved');
    }

    public function pay(PlatformBillingClient $client, string $cycle = 'mensal'): void
    {
        $cycle = $cycle === 'anual' ? 'anual' : 'mensal';
        $tenant = TenantContext::current();

        // Vitalício nunca gera cobrança, mesmo que alguém chame pay() direto.
        if ($tenant->isLifetime()) {
            return;
        }

        if (! $tenant->document_number) {
            $this->billingError = 'Cadastre o CNPJ ou CPF da empresa antes de assinar.';
            $this->billingErrorIsMissingDocument = true;

            return;
        }

        try {
            $charge = $client->createCharge($tenant, $cycle === 'anual' ? $tenant->yearlyPrice() : $tenant->monthlyPrice(), $cycle);
            $this->paymentLink = $charge['payment_link'];
            $this->billingError = null;
            $this->billingErrorIsMissingDocument = false;
        } catch (\Throwable $e) {
            $this->billingError = $e->getMessage();
            $this->billingErrorIsMissingDocument = false;
        }
    }

    public function render()
    {
        return view('livewire.admin.profile.edit', [
            'tenant' => TenantContext::current(),
        ]);
    }
}
