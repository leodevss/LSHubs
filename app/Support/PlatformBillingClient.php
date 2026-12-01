<?php

namespace App\Support;

use App\Models\Tenant;
use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Bills tenants for their LSHubs subscription itself, through LewSoft's own
 * Asaas account (config('services.platform_asaas')) -- unrelated to
 * AsaasClient, which uses each tenant's OWN Asaas account to bill THEIR
 * customers. Two different Asaas accounts, never mixed.
 */
class PlatformBillingClient
{
    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.platform_asaas.url'))
            ->withHeaders([
                'access_token' => config('services.platform_asaas.key'),
                'User-Agent' => 'LSHubs-platform/1.0',
            ])
            ->acceptJson();
    }

    public function findOrCreateCustomer(Tenant $tenant): string
    {
        if ($tenant->platform_asaas_customer_id) {
            return $tenant->platform_asaas_customer_id;
        }

        if (! $tenant->document_number) {
            throw new Exception('Cadastre o CNPJ ou CPF da empresa (em Minha Conta → Dados da empresa) antes de assinar.');
        }

        $adminEmail = $tenant->users()->where('type', 'admin')->value('email');

        $response = $this->http()->post('/customers', [
            'name' => $tenant->name,
            'cpfCnpj' => $tenant->document_number,
            'email' => $adminEmail,
            'externalReference' => (string) $tenant->id,
        ]);

        if ($response->failed()) {
            throw new Exception('Asaas plataforma (criar cliente): '.$this->errorMessage($response));
        }

        $customerId = $response->json('id');
        $tenant->update(['platform_asaas_customer_id' => $customerId]);

        return $customerId;
    }

    /**
     * Creates the monthly subscription charge for a tenant. externalReference
     * carries the tenant id so PlatformAsaasWebhookController knows whose
     * subscription to extend once it's paid.
     */
    public function createCharge(Tenant $tenant, float $amount, string $cycle = 'mensal'): array
    {
        $yearly = $cycle === 'anual';

        $customerId = $this->findOrCreateCustomer($tenant);

        $response = $this->http()->post('/payments', [
            'customer' => $customerId,
            'billingType' => 'UNDEFINED',
            'value' => $amount,
            'dueDate' => now()->addDays(3)->toDateString(),
            'description' => $yearly ? 'Assinatura LSHubs (anual, 12 meses)' : 'Assinatura LSHubs',
            // "12" = mensal; "12:anual" = anual (o webhook libera 365 dias).
            'externalReference' => $yearly ? $tenant->id.':anual' : (string) $tenant->id,
        ]);

        if ($response->failed()) {
            throw new Exception('Asaas plataforma (criar cobrança): '.$this->errorMessage($response));
        }

        return [
            'charge_id' => $response->json('id'),
            'payment_link' => $response->json('invoiceUrl'),
        ];
    }

    private function errorMessage(Response $response): string
    {
        $first = $response->json('errors.0.description');

        return $first ?: 'Erro HTTP '.$response->status().' ao falar com o Asaas.';
    }
}
