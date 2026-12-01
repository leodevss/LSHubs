<?php

namespace App\Livewire\Admin\Invoices;

use App\Models\Invoice;
use App\Support\InvoiceCharger;
use App\Support\SetupProgress;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    private const MONTH_NAMES = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
        5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
        9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
    ];

    /** Y-m of the month being viewed; defaults to the current month so the list starts small instead of dumping every invoice ever generated. */
    public string $month = '';

    #[Url]
    public string $status = '';

    #[Url(as: 'q')]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('invoicing'), 404);

        $this->month = now()->format('Y-m');
    }

    public function previousMonth(): void
    {
        $this->month = Carbon::createFromFormat('Y-m', $this->month)->subMonthNoOverflow()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = Carbon::createFromFormat('Y-m', $this->month)->addMonthNoOverflow()->format('Y-m');
    }

    public function goToCurrentMonth(): void
    {
        $this->month = now()->format('Y-m');
    }

    /** Mensagem do aviso que aparece depois de cobrar ([texto, ok|erro]). */
    public ?array $notice = null;

    /** "Cobrar no WhatsApp" de um cliente: a atrasada mais antiga, senão a próxima a vencer. */
    public function chargeCustomer(int $customerId): void
    {
        if (! $this->whatsappReady()) {
            return;
        }

        $invoice = InvoiceCharger::pick(Invoice::query()->with('customer')->where('customer_id', $customerId)->get());
        if (! $invoice) {
            $this->notice = ['Esse cliente não tem cobrança em aberto.', 'erro'];

            return;
        }

        $first = \App\Support\WhatsAppVoice::firstName((string) $invoice->customer?->name);
        $this->notice = match (InvoiceCharger::send($invoice)) {
            'sent' => ["Pronto! O Léo mandou a cobrança pro {$first} no WhatsApp.", 'ok'],
            'no_phone' => ["{$first} não tem WhatsApp cadastrado. Coloque o número na ficha dele.", 'erro'],
            'recent' => ["{$first} já foi cobrado nas últimas horas. Pra não incomodar, dá pra cobrar de novo amanhã.", 'erro'],
            default => ['Essa cobrança já está paga.', 'erro'],
        };
    }

    /** Cobra todos os atrasados de uma vez (qualquer mês), um por cliente, com intervalo entre as mensagens. */
    public function chargeAllOverdue(): void
    {
        if (! $this->whatsappReady()) {
            return;
        }

        $sent = InvoiceCharger::chargeAllOverdue();
        $this->notice = $sent
            ? ["O Léo vai cobrar {$sent} ".($sent === 1 ? 'cliente' : 'clientes').' no WhatsApp, um de cada vez, nos próximos minutos.', 'ok']
            : ['Nenhum atrasado pra cobrar agora (ou todos já foram cobrados nas últimas horas).', 'erro'];
    }

    private function whatsappReady(): bool
    {
        if (SetupProgress::whatsappConnected(TenantContext::current())) {
            return true;
        }
        $this->notice = ['Conecte o WhatsApp da loja primeiro, em Configurações → WhatsApp.', 'erro'];

        return false;
    }

    public function clearFilters(): void
    {
        $this->reset('status', 'search');
    }

    public function render()
    {
        $reference = Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();

        $monthInvoices = Invoice::query()
            ->with('customer')
            ->whereBetween('due_date', [$reference->copy()->startOfMonth(), $reference->copy()->endOfMonth()])
            ->orderBy('due_date')
            ->get()
            ->filter(fn (Invoice $invoice) => $invoice->customer !== null);

        // Os totais do topo são sempre do mês inteiro, mesmo filtrando por
        // status ou nome depois -- senão o resumo "some" junto com a busca,
        // que é justamente o contrário do que ajuda a enxergar o mês.
        $totals = [
            'total' => $monthInvoices->sum('amount'),
            'pago' => $monthInvoices->where('status', 'pago')->sum('amount'),
            'pendente' => $monthInvoices->where('status', 'pendente')->sum('amount'),
            'atrasado' => $monthInvoices->where('status', 'atrasado')->sum('amount'),
            'atrasadoCount' => $monthInvoices->where('status', 'atrasado')->count(),
        ];

        $filtered = $monthInvoices
            ->when($this->status, fn ($invoices) => $invoices->where('status', $this->status))
            ->when($this->search, fn ($invoices) => $invoices->filter(
                fn (Invoice $invoice) => str_contains(mb_strtolower($invoice->customer->name), mb_strtolower($this->search))
            ));

        // Agrupado por cliente (não uma lista solta) -- um cliente com um
        // ano de parcelas recorrentes não afoga o resto do mês; cada card
        // abaixo é "esse cliente, nesse mês".
        $customerGroups = $filtered
            ->groupBy('customer_id')
            ->map(fn ($invoices) => [
                'customer' => $invoices->first()->customer,
                'invoices' => $invoices->sortBy('due_date')->values(),
            ])
            ->sortBy(fn ($group) => $group['customer']->name)
            ->values();

        return view('livewire.admin.invoices.index', [
            'monthLabel' => self::MONTH_NAMES[(int) $reference->format('n')].'/'.$reference->format('Y'),
            'isCurrentMonth' => $reference->isSameMonth(now()),
            'customerGroups' => $customerGroups,
            'totals' => $totals,
            'overdueToCharge' => InvoiceCharger::overdueTargets()->count(),
        ]);
    }
}
