<?php

namespace App\Livewire\Admin\AsaasSettings;

use App\Support\AsaasClient;
use App\Support\TenantContext;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Edit extends Component
{
    public string $environment = 'sandbox';

    /** Left blank on load -- the real key is never sent back to the browser. */
    public string $apiKey = '';

    public bool $hasExistingKey = false;

    public ?string $webhookToken = null;

    public ?string $connectionResult = null;

    public bool $connectionOk = false;

    public string $lateFinePercentage = '';

    public string $lateInterestPercentage = '';

    public function mount(): void
    {
        $tenant = TenantContext::current();

        abort_unless($tenant->hasModule('invoicing'), 404);

        $this->environment = $tenant->asaas_environment ?? 'sandbox';
        $this->hasExistingKey = $tenant->hasAsaasConfigured();
        $this->webhookToken = $tenant->asaas_webhook_token;
        $this->lateFinePercentage = $tenant->late_fine_percentage !== null ? (string) $tenant->late_fine_percentage : '';
        $this->lateInterestPercentage = $tenant->late_interest_percentage !== null ? (string) $tenant->late_interest_percentage : '';
    }

    public function save(): void
    {
        $this->validate([
            'environment' => ['required', 'in:sandbox,production'],
            'apiKey' => ['nullable', 'string'],
            'lateFinePercentage' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'lateInterestPercentage' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ], [
            'lateFinePercentage.max' => 'O limite legal pra multa de atraso é 2%.',
            'lateInterestPercentage.max' => 'O padrão de mercado pra juros é até 1% ao mês.',
        ]);

        $tenant = TenantContext::current();

        if ($this->apiKey !== '') {
            $tenant->update(['asaas_api_key' => $this->apiKey, 'asaas_environment' => $this->environment]);
            $this->apiKey = '';
            $this->hasExistingKey = true;
        } else {
            $tenant->update(['asaas_environment' => $this->environment]);
        }

        $tenant->update([
            'late_fine_percentage' => $this->lateFinePercentage !== '' ? $this->lateFinePercentage : null,
            'late_interest_percentage' => $this->lateInterestPercentage !== '' ? $this->lateInterestPercentage : null,
        ]);

        if (! $tenant->asaas_webhook_token) {
            $this->generateWebhookToken();
        }

        $this->connectionResult = null;
        $this->dispatch('asaas-saved');
    }

    public function generateWebhookToken(): void
    {
        $tenant = TenantContext::current();
        $token = Str::random(48);

        $tenant->update(['asaas_webhook_token' => $token]);
        $this->webhookToken = $token;

        $this->dispatch('webhook-token-generated');
    }

    public function testConnection(): void
    {
        $tenant = TenantContext::current();

        if (! $tenant->hasAsaasConfigured()) {
            $this->connectionOk = false;
            $this->connectionResult = 'Salve uma chave de API antes de testar.';

            return;
        }

        $result = AsaasClient::for($tenant)->testConnection();

        $this->connectionOk = $result['ok'];
        $this->connectionResult = $result['message'];
    }

    public function render()
    {
        $tenant = TenantContext::current();

        return view('livewire.admin.asaas-settings.edit', [
            'webhookUrl' => $tenant->publicUrl('webhooks.asaas'),
            'savedEnvironment' => $tenant->asaas_environment ?? 'sandbox',
        ]);
    }
}
