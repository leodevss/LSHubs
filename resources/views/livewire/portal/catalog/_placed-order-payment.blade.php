@if ($orderPaymentStatus !== 'pago')
    @if ($placedOrder->invoice?->asaas_payment_link)
        <div class="space-y-2 mb-4">
            <a href="{{ $placedOrder->invoice->asaas_payment_link }}" target="_blank" rel="noopener"
               style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
               class="ardesk-shine block text-center rounded-xl py-3 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                Pagar agora
            </a>
            @if ($placedOrder->invoice->asaas_boleto_url)
                <a href="{{ $placedOrder->invoice->asaas_boleto_url }}" target="_blank" rel="noopener"
                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 35%, transparent);"
                   class="flex items-center justify-center gap-2 rounded-xl py-3 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                    Ver boleto (PDF)
                </a>
            @endif
        </div>
    @else
        <p class="text-xs opacity-50 text-center mb-4">O lojista vai combinar o pagamento com você.</p>
    @endif
@endif
