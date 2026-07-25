<?php

namespace App\Livewire\Admin\Customers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Support\AsaasClient;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Show extends Component
{
    use WithFileUploads;

    public Customer $customer;

    /** Pending upload, not yet saved. */
    public $contract = null;

    public string $contractStartedAt = '';

    public string $contractEndsAt = '';

    public string $contractMonthlyValue = '';

    public string $installmentAmount = '';

    public int $installmentCount = 12;

    public int $installmentDueDay = 10;

    public string $billingType = 'BOLETO';

    public string $phone = '';

    public string $addressLine = '';

    public string $addressNumber = '';

    public string $addressNeighborhood = '';

    public string $addressCity = '';

    public string $addressState = '';

    public string $addressZip = '';

    public function mount(Customer $customer): void
    {
        $this->customer = $customer;
        $this->contractStartedAt = optional($customer->contract_started_at)->format('Y-m-d') ?? '';
        $this->contractEndsAt = optional($customer->contract_ends_at)->format('Y-m-d') ?? '';
        $this->contractMonthlyValue = $customer->contract_monthly_value !== null ? (string) $customer->contract_monthly_value : '';
        $this->installmentAmount = $this->contractMonthlyValue;

        $this->phone = (string) $customer->phone;
        $this->addressLine = (string) $customer->address_line;
        $this->addressNumber = (string) $customer->address_number;
        $this->addressNeighborhood = (string) $customer->address_neighborhood;
        $this->addressCity = (string) $customer->address_city;
        $this->addressState = (string) $customer->address_state;
        $this->addressZip = (string) $customer->address_zip;
    }

    public function saveAddress(): void
    {
        $this->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'addressLine' => ['nullable', 'string', 'max:255'],
            'addressNumber' => ['nullable', 'string', 'max:20'],
            'addressNeighborhood' => ['nullable', 'string', 'max:255'],
            'addressCity' => ['nullable', 'string', 'max:255'],
            'addressState' => ['nullable', 'string', 'max:2'],
            'addressZip' => ['nullable', 'string', 'max:20'],
        ]);

        $this->customer->update([
            'phone' => $this->phone ?: null,
            'address_line' => $this->addressLine ?: null,
            'address_number' => $this->addressNumber ?: null,
            'address_neighborhood' => $this->addressNeighborhood ?: null,
            'address_city' => $this->addressCity ?: null,
            'address_state' => $this->addressState ?: null,
            'address_zip' => $this->addressZip ?: null,
        ]);

        $this->dispatch('address-saved');
    }

    public function toggleActive(): void
    {
        $this->customer->update(['active' => ! $this->customer->active]);
    }

    public function deleteCustomer()
    {
        // service_orders/invoices cascade-delete at the DB level already
        // (cascadeOnDelete() on the customer_id foreign keys).
        $this->customer->delete();

        return $this->redirectRoute('admin.customers.index', navigate: true);
    }

    public function generateInstallments(): void
    {
        $this->validate([
            'installmentAmount' => ['required', 'numeric', 'min:0.01'],
            'installmentCount' => ['required', 'integer', 'min:1', 'max:60'],
            'installmentDueDay' => ['required', 'integer', 'min:1', 'max:28'],
            'billingType' => ['required', 'in:BOLETO,PIX,UNDEFINED'],
        ]);

        $tenant = TenantContext::current();
        $asaasClient = $tenant->hasAsaasConfigured() ? AsaasClient::for($tenant) : null;
        $asaasFailures = 0;

        $firstDueDate = now()->day($this->installmentDueDay);
        if ($firstDueDate->isPast()) {
            $firstDueDate = $firstDueDate->addMonthNoOverflow();
        }

        for ($i = 0; $i < $this->installmentCount; $i++) {
            $invoice = Invoice::query()->create([
                'customer_id' => $this->customer->id,
                'amount' => $this->installmentAmount,
                'due_date' => $firstDueDate->copy()->addMonthsNoOverflow($i),
                'status' => 'pendente',
            ]);

            if ($asaasClient) {
                try {
                    $invoice->update($asaasClient->createCharge($invoice, $this->billingType));
                } catch (\Throwable $e) {
                    $asaasFailures++;
                    Log::warning('Asaas: falha ao criar cobrança para invoice.', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
                }
            }
        }

        $this->reset('installmentAmount');

        if ($asaasFailures > 0) {
            $this->addError('installmentAmount', "As parcelas foram criadas, mas {$asaasFailures} não sincronizaram com o Asaas. Confira a chave de API em Asaas → Testar conexão.");
        }

        $this->dispatch('installments-generated');
    }

    /**
     * For invoices created before Asaas was configured (or before this
     * feature existed) -- generates the real charge for one after the fact,
     * instead of only ever offering it at bulk-creation time.
     */
    public function syncInvoiceToAsaas(int $invoiceId): void
    {
        $tenant = TenantContext::current();

        if (! $tenant->hasAsaasConfigured()) {
            return;
        }

        // Scoped through the customer relation (not a bare Invoice::find)
        // so this can't be used to push another customer's invoice id
        // through and generate a charge against it.
        $invoice = $this->customer->invoices()->whereKey($invoiceId)->first();

        if (! $invoice || $invoice->asaas_charge_id || $invoice->status === 'pago') {
            return;
        }

        try {
            $invoice->update(AsaasClient::for($tenant)->createCharge($invoice, $this->billingType));
        } catch (\Throwable $e) {
            Log::warning('Asaas: falha ao sincronizar cobrança existente.', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
            $this->addError('installmentAmount', 'Não consegui gerar a cobrança no Asaas: '.$e->getMessage());
        }
    }

    /**
     * Requests Serasa negativacao for one overdue invoice. Asaas sends the
     * customer the legally-required prior notice as part of this flow --
     * LSHubs itself never contacts Serasa or the customer directly.
     */
    public function sendToSerasa(int $invoiceId): void
    {
        $tenant = TenantContext::current();

        if (! $tenant->hasAsaasConfigured()) {
            return;
        }

        $invoice = $this->customer->invoices()->whereKey($invoiceId)->first();

        if (! $invoice || ! $invoice->isEligibleForDunning()) {
            return;
        }

        if (! $this->customer->hasCompleteAddressForDunning()) {
            $this->addError('addressLine', 'Preencha telefone, endereço, número, bairro e CEP do cliente antes de enviar pro Serasa.');

            return;
        }

        try {
            $invoice->update(AsaasClient::for($tenant)->createDunning($invoice));
        } catch (\Throwable $e) {
            Log::warning('Asaas: falha ao solicitar negativação.', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
            $this->addError('installmentAmount', 'Não consegui enviar pro Serasa: '.$e->getMessage());
        }
    }

    public function uploadContract(): void
    {
        $this->validate([
            // PDF only: this is meant to be a document (contract/agreement),
            // not an arbitrary file upload -- keeps the accepted surface small.
            'contract' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        if ($this->customer->contract_path) {
            Storage::disk('public')->delete($this->customer->contract_path);
        }

        $this->customer->update([
            'contract_path' => $this->contract->store('contracts', 'public'),
        ]);

        $this->contract = null;
        $this->dispatch('contract-uploaded');
    }

    public function removeContract(): void
    {
        if ($this->customer->contract_path) {
            Storage::disk('public')->delete($this->customer->contract_path);
            $this->customer->update(['contract_path' => null]);
        }
    }

    public function saveDates(): void
    {
        $this->validate([
            'contractStartedAt' => ['nullable', 'date'],
            'contractEndsAt' => ['nullable', 'date', 'after_or_equal:contractStartedAt'],
            'contractMonthlyValue' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->customer->update([
            'contract_started_at' => $this->contractStartedAt ?: null,
            'contract_ends_at' => $this->contractEndsAt ?: null,
            'contract_monthly_value' => $this->contractMonthlyValue ?: null,
        ]);

        // Keep the installments form in sync so "Gerar parcelas" starts
        // pre-filled with the contract's value instead of being retyped.
        $this->installmentAmount = $this->contractMonthlyValue;

        $this->dispatch('dates-saved');
    }

    public function render()
    {
        return view('livewire.admin.customers.show', [
            'serviceOrders' => $this->customer->serviceOrders()->latest()->get(),
            'invoices' => $this->customer->invoices()->latest('due_date')->get(),
            'asaasConfigured' => TenantContext::current()->hasAsaasConfigured(),
        ]);
    }
}
