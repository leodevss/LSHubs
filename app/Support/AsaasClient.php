<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Tenant;
use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin wrapper around Asaas's payment API (docs.asaas.com), scoped to a
 * single tenant's own account -- each lojista bills through their own Asaas
 * account, not a shared LewSoft one, so credentials always come from the
 * Tenant record rather than global config.
 */
class AsaasClient
{
    public function __construct(private readonly Tenant $tenant) {}

    public static function for(Tenant $tenant): self
    {
        return new self($tenant);
    }

    private function baseUrl(): string
    {
        return $this->tenant->asaas_environment === 'production'
            ? 'https://api.asaas.com/v3'
            : 'https://api-sandbox.asaas.com/v3';
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->withHeaders([
                'access_token' => $this->tenant->asaas_api_key,
                // Mandatory for any Asaas root account created from
                // 2024-06-13 onward, which this one is.
                'User-Agent' => 'LSHubs/1.0 ('.$this->tenant->asaas_environment.')',
            ])
            ->acceptJson();
    }

    /**
     * A cheap, side-effect-free call used purely to confirm the stored key
     * is valid for the selected environment before relying on it anywhere
     * else -- distinguishes "wrong key" from "wrong environment" from
     * "Asaas unreachable" for the person configuring it.
     */
    public function testConnection(): array
    {
        $response = $this->http()->get('/customers', ['limit' => 1]);

        if ($response->successful()) {
            return ['ok' => true, 'message' => 'Conectado com sucesso.'];
        }

        return ['ok' => false, 'message' => $this->errorMessage($response)];
    }

    /**
     * Asaas allows creating duplicate customers with the same cpfCnpj, so
     * callers are responsible for de-duplication -- we persist the returned
     * Asaas customer id on our own Customer record (asaas_customer_id) and
     * reuse it on every subsequent call instead of searching Asaas by CPF.
     */
    public function findOrCreateCustomer(Customer $customer): string
    {
        if ($customer->asaas_customer_id) {
            return $customer->asaas_customer_id;
        }

        $response = $this->http()->post('/customers', [
            'name' => $customer->name,
            'cpfCnpj' => $customer->cpf,
            'email' => $customer->email,
            'mobilePhone' => $customer->phone,
        ]);

        if ($response->failed()) {
            throw new Exception('Asaas (criar cliente): '.$this->errorMessage($response));
        }

        $asaasCustomerId = $response->json('id');
        $customer->update(['asaas_customer_id' => $asaasCustomerId]);

        return $asaasCustomerId;
    }

    /**
     * Creates the real charge in Asaas for an already-persisted Invoice and
     * returns the fields worth storing on it. Does not save them itself --
     * the caller decides how (some callers may want to wrap this in their
     * own transaction/error handling).
     */
    public function createCharge(Invoice $invoice, string $billingType = 'BOLETO'): array
    {
        $asaasCustomerId = $this->findOrCreateCustomer($invoice->customer);

        $payload = [
            'customer' => $asaasCustomerId,
            'billingType' => $billingType,
            'value' => (float) $invoice->amount,
            'dueDate' => $invoice->due_date->toDateString(),
            'description' => $invoice->description ?: $invoice->serviceOrder?->description,
        ];

        // "Parcela 2/6" ajuda o cliente a reconhecer a cobrança certa quando
        // olha o extrato/boleto do Asaas, sem precisar abrir o link.
        if ($invoice->isInstallmentPlan()) {
            $payload['description'] = trim(($payload['description'] ?: '').' ('.$invoice->installmentLabel().')');
        }

        // Both opt-in per tenant (null = don't charge anything extra for
        // being late) -- fine is a one-time %, interest accrues monthly and
        // Asaas prorates it per day of delay on its own.
        if ($this->tenant->late_fine_percentage !== null) {
            $payload['fine'] = ['value' => (float) $this->tenant->late_fine_percentage, 'type' => 'PERCENTAGE'];
        }

        if ($this->tenant->late_interest_percentage !== null) {
            $payload['interest'] = ['value' => (float) $this->tenant->late_interest_percentage];
        }

        $response = $this->http()->post('/payments', $payload);

        if ($response->failed()) {
            throw new Exception('Asaas (criar cobrança): '.$this->errorMessage($response));
        }

        return [
            'asaas_charge_id' => $response->json('id'),
            'asaas_boleto_url' => $response->json('bankSlipUrl'),
            'asaas_payment_link' => $response->json('invoiceUrl'),
        ];
    }

    /**
     * Requests Serasa negativacao for an overdue charge. Asaas itself
     * handles the legally-required prior notice to the customer (CDC art.
     * 43) as part of this flow -- LSHubs only ever triggers the request,
     * never contacts Serasa directly.
     */
    public function createDunning(Invoice $invoice): array
    {
        $customer = $invoice->customer;

        $response = $this->http()->post('/paymentDunnings', [
            'payment' => $invoice->asaas_charge_id,
            'type' => 'CREDIT_BUREAU',
            'customerName' => $customer->name,
            'customerCpfCnpj' => $customer->cpf,
            'customerPrimaryPhone' => $customer->phone,
            'customerPostalCode' => preg_replace('/\D/', '', (string) $customer->address_zip),
            'customerAddress' => $customer->address_line,
            'customerAddressNumber' => $customer->address_number,
            'customerProvince' => $customer->address_neighborhood,
        ]);

        if ($response->failed()) {
            throw new Exception('Asaas (negativação): '.$this->errorMessage($response));
        }

        return [
            'asaas_dunning_id' => $response->json('id'),
            'dunning_requested_at' => now(),
        ];
    }

    /**
     * Deletes a not-yet-paid charge in Asaas -- used when an invoice was
     * created by mistake (wrong batch of installments, wrong amount) and
     * needs to disappear from the customer's side too, not just locally.
     * Asaas refuses to delete a charge that's already been received/
     * confirmed, which is fine: callers only reach this for unpaid invoices.
     */
    /**
     * QR code + "copia e cola" do PIX de uma cobrança (vale também pra boleto:
     * o Asaas emite boleto com PIX). Devolve null se não houver PIX pra ela.
     *
     * @return array{payload: string, image: string, expires: ?string}|null
     */
    public function pixQrCode(string $chargeId): ?array
    {
        $response = $this->http()->timeout(8)->get("/payments/{$chargeId}/pixQrCode");

        if ($response->failed() || ! $response->json('payload')) {
            return null;
        }

        return [
            'payload' => (string) $response->json('payload'),
            'image' => (string) $response->json('encodedImage'),
            'expires' => $response->json('expirationDate'),
        ];
    }

    public function deleteCharge(string $chargeId): void
    {
        $response = $this->http()->delete("/payments/{$chargeId}");

        if ($response->failed()) {
            throw new Exception('Asaas (excluir cobrança): '.$this->errorMessage($response));
        }
    }

    /**
     * "Recebi em dinheiro/PIX direto": dá baixa na cobrança no Asaas também,
     * senão ele continua cobrando e lembrando o cliente de algo já pago.
     */
    public function receiveInCash(string $chargeId, float $value, string $date): void
    {
        $response = $this->http()->post("/payments/{$chargeId}/receiveInCash", [
            'paymentDate' => $date,
            'value' => $value,
            'notifyCustomer' => false,
        ]);

        if ($response->failed()) {
            throw new Exception('Asaas (confirmar recebimento): '.$this->errorMessage($response));
        }
    }

    private function errorMessage(Response $response): string
    {
        $first = $response->json('errors.0.description');

        return $first ?: 'Erro HTTP '.$response->status().' ao falar com o Asaas.';
    }
}
