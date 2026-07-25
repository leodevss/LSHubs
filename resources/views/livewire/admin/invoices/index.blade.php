<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Cobranças</h1>
        <p class="text-sm text-slate-500 mt-1">{{ $invoices->count() }} cobrança(s) registrada(s).</p>
    </div>

    <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
        @forelse ($invoices as $invoice)
            <div class="flex items-center gap-4 px-5 py-4 {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium">{{ $invoice->customer->name }}</div>
                    <div class="text-xs text-slate-500">Vence em {{ $invoice->due_date->format('d/m/Y') }}</div>
                </div>
                <div class="text-sm font-medium w-28 text-right">R$ {{ number_format($invoice->amount, 2, ',', '.') }}</div>
                <span @class([
                    'text-xs font-medium px-2.5 py-1 rounded-full shrink-0' => true,
                    'bg-emerald-500/10 text-emerald-400' => $invoice->status === 'pago',
                    'bg-amber-500/10 text-amber-400' => $invoice->status === 'pendente',
                    'bg-red-500/10 text-red-400' => $invoice->status === 'atrasado',
                ])>
                    {{ ucfirst($invoice->status) }}
                </span>
            </div>
        @empty
            <div class="px-5 py-10 text-center text-sm text-slate-500">Nenhuma cobrança.</div>
        @endforelse
    </div>
</div>
