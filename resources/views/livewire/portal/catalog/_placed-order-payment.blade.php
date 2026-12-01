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
    @elseif ($whatsappNumber = \App\Support\TenantContext::current()->whatsapp_sender_number)
        {{-- No Asaas configured (or the charge failed) -- rather than leave
             the customer with nothing to do, send them straight to the
             lojista's WhatsApp to sort out payment there. --}}
        <a href="https://wa.me/{{ $whatsappNumber }}?text={{ rawurlencode("Olá! Fiz o pedido #{$placedOrder->id} no valor de R$ ".number_format($placedOrder->total_amount, 2, ',', '.').' e gostaria de combinar o pagamento.') }}"
           target="_blank" rel="noopener"
           style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
           class="ardesk-shine block text-center rounded-xl py-3 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98] mb-4">
            Finalizar no WhatsApp
        </a>
    @else
        <p class="text-xs opacity-50 text-center mb-4">O lojista vai combinar o pagamento com você.</p>
    @endif
@endif
