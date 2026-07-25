<div class="mt-4">
    <h1 class="text-lg font-medium mb-6">Minhas cobranças</h1>

    <div class="space-y-2">
        @forelse ($invoices as $invoice)
            <a href="{{ route('portal.invoices.show', $invoice) }}" class="flex items-center justify-between rounded-lg px-4 py-3"
               style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                <div>
                    <div class="text-sm">R$ {{ number_format($invoice->amount, 2, ',', '.') }}</div>
                    <div class="text-xs opacity-60">Vencimento {{ $invoice->due_date->format('d/m/Y') }}</div>
                </div>
                <div class="flex items-center gap-2">
                    @if ($invoice->status !== 'pago' && $invoice->asaas_payment_link)
                        <span class="text-xs opacity-60">Pagar &rarr;</span>
                    @endif
                    <span @class([
                        'text-xs' => true,
                        'text-emerald-400' => $invoice->status === 'pago',
                        'text-amber-400' => $invoice->status === 'pendente',
                        'text-red-400' => $invoice->status === 'atrasado',
                    ])>{{ ucfirst($invoice->status) }}</span>
                </div>
            </a>
        @empty
            <p class="text-sm opacity-50">Nenhuma cobrança encontrada.</p>
        @endforelse
    </div>
</div>
