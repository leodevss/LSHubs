<div class="mt-4">
    <a href="{{ route('portal.invoices.index') }}" class="text-xs opacity-60">&larr; Voltar</a>

    <div class="mt-6 rounded-lg p-6 text-center"
         style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
        <div class="text-2xl font-semibold">R$ {{ number_format($invoice->amount, 2, ',', '.') }}</div>
        <div class="text-sm opacity-60 mt-1">Vencimento {{ $invoice->due_date->format('d/m/Y') }}</div>
        <span @class([
            'inline-block mt-3 text-xs px-2 py-1 rounded-full' => true,
            'bg-emerald-950 text-emerald-400' => $invoice->status === 'pago',
            'bg-amber-950 text-amber-400' => $invoice->status === 'pendente',
            'bg-red-950 text-red-400' => $invoice->status === 'atrasado',
        ])>{{ ucfirst($invoice->status) }}</span>
    </div>

    @if ($invoice->status !== 'pago')
        @if ($invoice->asaas_payment_link)
            <div class="mt-6 space-y-2">
                <a href="{{ $invoice->asaas_payment_link }}" target="_blank" rel="noopener"
                   style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                   class="block text-center rounded-xl py-3 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                    Pagar agora
                </a>
                @if ($invoice->asaas_boleto_url)
                    <a href="{{ $invoice->asaas_boleto_url }}" target="_blank" rel="noopener"
                       style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 35%, transparent);"
                       class="flex items-center justify-center gap-2 rounded-xl py-3 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                        Ver boleto (PDF)
                    </a>
                @endif
            </div>
        @else
            <p class="text-xs opacity-50 text-center mt-6">
                O link de pagamento ainda não foi gerado pra essa cobrança.
            </p>
        @endif
    @endif
</div>
