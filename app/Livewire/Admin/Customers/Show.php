<?php

namespace App\Livewire\Admin\Customers;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Customer;
use App\Models\Invoice;
use App\Support\AsaasClient;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Show extends Component
{
    use WithFileUploads;

    public Customer $customer;

    /**
     * Mesma chave que groupInvoices() usa (installment_group_id, ou
     * "single-{id}" pra cobrança avulsa) -- guarda qual lote acabou de ser
     * gerado nesta ação, pra abrir ele sozinho na lista de Cobranças em vez
     * do admin ter que procurar e clicar, já que a lista é ordenada por
     * vencimento (não por criação) e o lote novo pode cair no meio dela.
     */
    public ?string $justGeneratedGroupId = null;

    /** Pending upload, not yet saved. */
    public $contract = null;

    /** Marca cliente de venda avulsa (sem contrato recorrente) -- esconde início/fim/valor mensal, que não fazem sentido pra esse caso. */
    public bool $isOneTimeSale = false;

    public string $contractStartedAt = '';

    public string $contractEndsAt = '';

    public string $contractMonthlyValue = '';

    public string $installmentAmount = '';

    public int $installmentCount = 12;

    /** Y-m-d. Replaces a bare "due day" -- a contract already in progress
     *  needs to pick up from a specific month, not always start from today. */
    public string $firstInstallmentDueDate = '';

    public string $billingType = 'BOLETO';

    /** O que foi vendido -- ex: "Ar-condicionado Split 12000 BTU + instalação". Aparece no boleto/PIX do Asaas. */
    public string $saleDescription = '';

    public string $saleTotalAmount = '';

    public int $saleInstallmentCount = 1;

    public string $saleFirstDueDate = '';

    public string $saleBillingType = 'BOLETO';

    public string $phone = '';

    public string $addressLine = '';

    public string $addressNumber = '';

    public string $complemento = '';

    public string $addressNeighborhood = '';

    public string $addressCity = '';

    public string $addressState = '';

    public string $addressZip = '';

    public function mount(Customer $customer): void
    {
        $this->customer = $customer;
        $this->isOneTimeSale = (bool) $customer->is_one_time_sale;
        $this->contractStartedAt = optional($customer->contract_started_at)->format('Y-m-d') ?? '';
        $this->contractEndsAt = optional($customer->contract_ends_at)->format('Y-m-d') ?? '';
        $this->contractMonthlyValue = $customer->contract_monthly_value !== null ? (string) $customer->contract_monthly_value : '';
        $this->installmentAmount = $this->contractMonthlyValue;

        $this->firstInstallmentDueDate = $this->suggestedFirstDueDate()->format('Y-m-d');
        $this->installmentCount = $this->remainingContractMonths() ?? 12;

        // Not tied to the contract's billing day -- a week out is a
        // reasonable default for a one-off sale (a repair, a product sold
        // outside the recurring plan) generated any day of the month.
        $this->saleFirstDueDate = now()->addDays(7)->format('Y-m-d');

        $this->phone = (string) $customer->phone;
        $this->addressLine = (string) $customer->address_line;
        $this->addressNumber = (string) $customer->address_number;
        $this->complemento = (string) $customer->complemento;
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
            'complemento' => ['nullable', 'string', 'max:255'],
            'addressNeighborhood' => ['nullable', 'string', 'max:255'],
            'addressCity' => ['nullable', 'string', 'max:255'],
            'addressState' => ['nullable', 'string', 'max:2'],
            'addressZip' => ['nullable', 'string', 'max:20'],
        ]);

        $this->customer->update([
            'phone' => $this->phone ?: null,
            'address_line' => $this->addressLine ?: null,
            'address_number' => $this->addressNumber ?: null,
            'complemento' => $this->complemento ?: null,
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
            'firstInstallmentDueDate' => ['required', 'date'],
            'billingType' => ['required', 'in:BOLETO,PIX,UNDEFINED'],
        ]);

        $asaasFailures = 0;
        $firstDueDate = Carbon::parse($this->firstInstallmentDueDate);
        $groupId = $this->installmentCount > 1 ? (string) Str::uuid() : null;

        for ($i = 0; $i < $this->installmentCount; $i++) {
            $ok = $this->createBilledInvoice(
                amount: (float) $this->installmentAmount,
                dueDate: $firstDueDate->copy()->addMonthsNoOverflow($i),
                billingType: $this->billingType,
                description: 'Mensalidade',
                installmentGroupId: $groupId,
                installmentNumber: $groupId ? $i + 1 : null,
                installmentTotal: $groupId ? $this->installmentCount : null,
            );

            if (! $ok) {
                $asaasFailures++;
            }
        }

        $this->notifyInvoicesGenerated($this->installmentCount, 'Mensalidade', (float) $this->installmentAmount, $firstDueDate);

        $this->reset('installmentAmount');

        // Re-suggest for the next batch -- now that these invoices exist,
        // "continue from the last one" naturally points past what was just
        // created, instead of offering to overlap it again.
        $this->firstInstallmentDueDate = $this->suggestedFirstDueDate()->format('Y-m-d');
        $this->installmentCount = $this->remainingContractMonths() ?? 12;

        if ($asaasFailures > 0) {
            $this->addError('installmentAmount', "As parcelas foram criadas, mas {$asaasFailures} não sincronizaram com o Asaas. Confira a chave de API em Asaas → Testar conexão.");
        }

        $this->dispatch('installments-generated');
    }

    /**
     * Divide saleTotalAmount em saleInstallmentCount parcelas mensais, com o
     * resto de centavos (de uma divisão que não fecha exato, tipo R$100/3)
     * jogado na última parcela -- assim a soma das parcelas bate exatamente
     * com o valor total, nunca falta nem sobra 1 centavo em algum lugar.
     * Usado tanto pela prévia ao vivo quanto por generateSale() de verdade,
     * então o que o admin vê antes de gerar é exatamente o que é criado.
     *
     * @return array<int, array{amount: float, due_date: Carbon}>
     */
    public function installmentPreview(): array
    {
        $total = (float) str_replace(',', '.', $this->saleTotalAmount ?: '0');
        $count = max(1, $this->saleInstallmentCount);

        if ($total <= 0 || ! $this->saleFirstDueDate) {
            return [];
        }

        $firstDueDate = Carbon::parse($this->saleFirstDueDate);
        $totalCents = (int) round($total * 100);
        $baseCents = intdiv($totalCents, $count);
        $remainderCents = $totalCents - ($baseCents * $count);

        return collect(range(0, $count - 1))->map(fn (int $i) => [
            'amount' => ($baseCents + ($i === $count - 1 ? $remainderCents : 0)) / 100,
            'due_date' => $firstDueDate->copy()->addMonthsNoOverflow($i),
        ])->all();
    }

    /**
     * Uma venda avulsa fora do contrato mensal -- um conserto, um produto
     * vendido e instalado, qualquer coisa que não seja a mensalidade
     * recorrente. Pode ser 1 cobrança só ou várias parcelas (mesmo motor de
     * geração de installments do contrato, só que agrupadas por essa venda
     * específica em vez de "os meses que faltam").
     */
    public function generateSale(): void
    {
        $this->validate([
            'saleDescription' => ['nullable', 'string', 'max:255'],
            'saleTotalAmount' => ['required', 'numeric', 'min:0.01'],
            'saleInstallmentCount' => ['required', 'integer', 'min:1', 'max:60'],
            'saleFirstDueDate' => ['required', 'date'],
            'saleBillingType' => ['required', 'in:BOLETO,PIX,UNDEFINED'],
        ]);

        $installments = $this->installmentPreview();
        $groupId = count($installments) > 1 ? (string) Str::uuid() : null;
        $asaasFailures = 0;

        foreach ($installments as $i => $installment) {
            $ok = $this->createBilledInvoice(
                amount: $installment['amount'],
                dueDate: $installment['due_date'],
                billingType: $this->saleBillingType,
                description: $this->saleDescription ?: null,
                installmentGroupId: $groupId,
                installmentNumber: $groupId ? $i + 1 : null,
                installmentTotal: $groupId ? count($installments) : null,
            );

            if (! $ok) {
                $asaasFailures++;
            }
        }

        if ($installments) {
            $this->notifyInvoicesGenerated(count($installments), $this->saleDescription ?: 'sua compra', $installments[0]['amount'], $installments[0]['due_date']);
        }

        $this->reset('saleDescription', 'saleTotalAmount');
        $this->saleInstallmentCount = 1;
        $this->saleFirstDueDate = now()->addDays(7)->format('Y-m-d');

        if ($asaasFailures > 0) {
            $this->addError('saleTotalAmount', "A venda foi registrada, mas {$asaasFailures} parcela(s) não sincronizaram com o Asaas. Confira a chave de API em Asaas → Testar conexão.");
        }

        $this->dispatch('sale-generated');
    }

    /**
     * Um WhatsApp só por lote (não um por parcela) avisando que a(s)
     * cobrança(s) existe(m) e explicando o processo -- diferente do lembrete
     * de vencimento (SendInvoiceReminders), que avisa perto da data, esse é
     * a primeira notícia que o cliente recebe de que a cobrança foi gerada.
     * Silencioso (sem erro pro admin) se o cliente não tem telefone
     * cadastrado -- a cobrança já foi criada de qualquer jeito.
     */
    private function notifyInvoicesGenerated(int $quantidade, string $descricao, float $valorPorParcela, Carbon $primeiroVencimento): void
    {
        if (! $this->customer->phone) {
            return;
        }

        $tenant = TenantContext::current();

        $message = $tenant->renderInvoiceGeneratedMessage([
            'nome' => explode(' ', $this->customer->name)[0],
            'quantidade' => $quantidade,
            'descricao' => $descricao,
            'valor' => number_format($valorPorParcela, 2, ',', '.'),
            'vencimento' => $primeiroVencimento->format('d/m/Y'),
            'link' => $tenant->publicUrl('portal.invoices.index'),
        ]);

        SendWhatsAppMessage::dispatch($tenant, $this->customer->phone, $message);
    }

    /**
     * Creates one Invoice and, if Asaas is configured, its real charge.
     * Returns false (rather than throwing) on an Asaas failure -- the
     * invoice itself is still created and usable, callers just report the
     * sync failure to the admin without losing what did succeed.
     */
    private function createBilledInvoice(
        float $amount,
        Carbon $dueDate,
        string $billingType,
        ?string $description = null,
        ?string $installmentGroupId = null,
        ?int $installmentNumber = null,
        ?int $installmentTotal = null,
    ): bool {
        $invoice = Invoice::query()->create([
            'customer_id' => $this->customer->id,
            'amount' => $amount,
            'description' => $description,
            'due_date' => $dueDate,
            'status' => 'pendente',
            'installment_group_id' => $installmentGroupId,
            'installment_number' => $installmentNumber,
            'installment_total' => $installmentTotal,
        ]);

        $this->justGeneratedGroupId = $installmentGroupId ?? ('single-'.$invoice->id);

        $tenant = TenantContext::current();

        if (! $tenant->hasAsaasConfigured()) {
            return true;
        }

        try {
            $invoice->update(AsaasClient::for($tenant)->createCharge($invoice, $billingType));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Asaas: falha ao criar cobrança para invoice.', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Picks up right after the last invoice already generated for this
     * customer -- the natural default for a contract that's already in
     * progress (some months billed before this feature existed, or in a
     * previous batch). Falls back to "next day 10" only when there's no
     * invoice history yet to anchor to.
     */
    private function suggestedFirstDueDate(): Carbon
    {
        $lastDueDate = $this->customer->invoices()->max('due_date');

        if ($lastDueDate) {
            return Carbon::parse($lastDueDate)->addMonthNoOverflow();
        }

        $default = now()->day(10);

        return $default->isPast() ? $default->addMonthNoOverflow() : $default;
    }

    /**
     * Whole months between the (currently chosen) first installment date and
     * contract_ends_at -- shown as a hint and used as the default parcel
     * count, so "gerar parcelas" doesn't default to a flat 12 for a contract
     * that only has, say, 4 months left to run. Null when no end date is
     * set (nothing to compute against).
     */
    public function remainingContractMonths(): ?int
    {
        if (! $this->customer->contract_ends_at || ! $this->firstInstallmentDueDate) {
            return null;
        }

        $start = Carbon::parse($this->firstInstallmentDueDate);
        $end = $this->customer->contract_ends_at;

        if ($start->greaterThan($end)) {
            return 0;
        }

        // Carbon 3's diffInMonths() returns a float; this method promises a
        // whole month count (it feeds an <input type="number">), so truncate.
        return (int) $start->diffInMonths($end) + 1;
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
     * Removes one invoice that hasn't been paid -- the fix for "gerei as
     * parcelas errado". Paid invoices are never eligible (that's real
     * payment history, not a mistake to undo), and if a real Asaas charge
     * already exists for it, that gets deleted too so the customer doesn't
     * still see/pay a charge that no longer exists on this side.
     */
    /**
     * "Recebi em dinheiro / PIX direto": marca a cobrança como paga e manda o
     * comprovante no WhatsApp (sem link, só a confirmação). Se ela existe no
     * Asaas, dá baixa lá também -- senão o Asaas continuaria cobrando o cliente.
     */
    public function markPaid(int $invoiceId): void
    {
        $invoice = $this->customer->invoices()->whereKey($invoiceId)->first();

        if (! $invoice || $invoice->status === 'pago') {
            return;
        }

        $tenant = TenantContext::current();

        if ($invoice->asaas_charge_id && $tenant->hasAsaasConfigured()) {
            try {
                AsaasClient::for($tenant)->receiveInCash($invoice->asaas_charge_id, (float) $invoice->amount, now()->toDateString());
            } catch (\Throwable $e) {
                Log::warning('Asaas: falha ao confirmar recebimento em dinheiro.', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
                $this->addError('installmentAmount', 'Não consegui dar baixa no Asaas, então não marquei como paga: '.$e->getMessage());

                return;
            }
        }

        $invoice->update(['status' => 'pago', 'paid_at' => now(), 'paid_via' => 'manual']);
        \App\Support\PaymentReceipt::send($invoice);
    }

    public function deleteInvoice(int $invoiceId): void
    {
        $invoice = $this->customer->invoices()->whereKey($invoiceId)->first();

        if (! $invoice || $invoice->status === 'pago') {
            return;
        }

        $tenant = TenantContext::current();

        if ($invoice->asaas_charge_id && $tenant->hasAsaasConfigured()) {
            try {
                AsaasClient::for($tenant)->deleteCharge($invoice->asaas_charge_id);
            } catch (\Throwable $e) {
                Log::warning('Asaas: falha ao excluir cobrança.', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
                $this->addError('installmentAmount', 'A cobrança foi removida aqui, mas não consegui excluí-la no Asaas -- confira lá manualmente: '.$e->getMessage());
            }
        }

        $invoice->delete();
    }

    /**
     * One click to undo a whole batch generated with the wrong value/count/
     * date -- deleting one by one would mean confirming N times. Only
     * touches invoices still 'pendente' (a fresh, never-charged batch);
     * 'atrasado' ones are left alone since those likely represent real
     * overdue debt from before, not a same-session mistake.
     */
    public function deleteAllPendingInvoices(): void
    {
        $tenant = TenantContext::current();
        $asaasClient = $tenant->hasAsaasConfigured() ? AsaasClient::for($tenant) : null;

        $pending = $this->customer->invoices()->where('status', 'pendente')->get();

        foreach ($pending as $invoice) {
            if ($asaasClient && $invoice->asaas_charge_id) {
                try {
                    $asaasClient->deleteCharge($invoice->asaas_charge_id);
                } catch (\Throwable $e) {
                    Log::warning('Asaas: falha ao excluir cobrança (lote).', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
                }
            }

            $invoice->delete();
        }

        $this->firstInstallmentDueDate = $this->suggestedFirstDueDate()->format('Y-m-d');
        $this->installmentCount = $this->remainingContractMonths() ?? 12;

        $this->dispatch('invoices-deleted');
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
            'isOneTimeSale' => ['boolean'],
            'contractStartedAt' => ['nullable', 'date'],
            'contractEndsAt' => ['nullable', 'date', 'after_or_equal:contractStartedAt'],
            'contractMonthlyValue' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Venda avulsa não tem início/fim/valor mensal -- marcar a caixa
        // limpa esses campos de vez, pra não ficar data velha escondida
        // reaparecendo se o admin desmarcar depois.
        $this->customer->update([
            'is_one_time_sale' => $this->isOneTimeSale,
            'contract_started_at' => $this->isOneTimeSale ? null : ($this->contractStartedAt ?: null),
            'contract_ends_at' => $this->isOneTimeSale ? null : ($this->contractEndsAt ?: null),
            'contract_monthly_value' => $this->isOneTimeSale ? null : ($this->contractMonthlyValue ?: null),
        ]);

        if ($this->isOneTimeSale) {
            $this->contractStartedAt = '';
            $this->contractEndsAt = '';
            $this->contractMonthlyValue = '';
        }

        // Keep the installments form in sync so "Gerar parcelas" starts
        // pre-filled with the contract's value and an up-to-date remaining-
        // months count, instead of being retyped or left stale.
        $this->installmentAmount = $this->contractMonthlyValue;
        $this->installmentCount = $this->remainingContractMonths() ?? $this->installmentCount;

        $this->dispatch('dates-saved');
    }

    public function render()
    {
        $tenant = TenantContext::current();
        $invoices = $this->customer->invoices()->latest('due_date')->get();

        return view('livewire.admin.customers.show', [
            'hasServiceOrders' => $tenant->hasModule('service_orders'),
            'hasInvoicing' => $tenant->hasModule('invoicing'),
            'serviceOrders' => $this->customer->serviceOrders()->latest()->get(),
            'invoices' => $invoices,
            'invoiceGroups' => $this->groupInvoices($invoices),
            'billing' => $this->billingSummary($invoices),
            'asaasConfigured' => $tenant->hasAsaasConfigured(),
            'paymentReceiptEnabled' => (bool) $tenant->payment_receipt_enabled,
        ]);
    }

    /**
     * Junta as parcelas de uma mesma venda/mensalidade (installment_group_id)
     * numa única linha com barra de progresso, em vez de listar cada parcela
     * solta -- é o que deixa "quantas já foram pagas" claro de bater o olho.
     * Cobranças avulsas (sem grupo) continuam aparecendo uma por uma, como
     * sempre.
     *
     * @return Collection<int, array{invoices: Collection<int, Invoice>, is_group: bool, total: float, paid_count: int, has_overdue: bool, description: ?string}>
     */
    private function groupInvoices(Collection $invoices): Collection
    {
        return $invoices
            ->groupBy(fn (Invoice $invoice) => $invoice->installment_group_id ?? 'single-'.$invoice->id)
            ->map(function (Collection $group, string $key) {
                $sorted = $group->sortBy('installment_number')->values();

                return [
                    'key' => $key,
                    'invoices' => $sorted,
                    'is_group' => $sorted->count() > 1,
                    'total' => (float) $sorted->sum('amount'),
                    'paid_count' => $sorted->where('status', 'pago')->count(),
                    'has_overdue' => $sorted->contains('status', 'atrasado'),
                    'description' => $sorted->first()->description,
                ];
            })
            ->values();
    }

    /**
     * Resumo financeiro deste cliente (não do tenant todo) -- mostrado no
     * topo da ficha pra dar uma visão geral sem precisar rolar até a lista
     * de cobranças.
     *
     * @return array{total: float, recebido: float, pendente: float, atrasado: float, atrasado_count: int}
     */
    private function billingSummary(Collection $invoices): array
    {
        return [
            'total' => (float) $invoices->sum('amount'),
            'recebido' => (float) $invoices->where('status', 'pago')->sum('amount'),
            'pendente' => (float) $invoices->where('status', 'pendente')->sum('amount'),
            'atrasado' => (float) $invoices->where('status', 'atrasado')->sum('amount'),
            'atrasado_count' => $invoices->where('status', 'atrasado')->count(),
        ];
    }
}
