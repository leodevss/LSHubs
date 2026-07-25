@if ($placedOrder)
    <div class="ardesk-fade-up rounded-2xl p-6 text-center mb-4"
         style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
        <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full mb-3 bg-emerald-400/15 text-emerald-400">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
        </span>
        <div class="text-sm font-semibold mb-1">Pedido feito com sucesso!</div>
        <div class="text-2xl font-semibold mt-2">R$ {{ number_format($placedOrder->total_amount, 2, ',', '.') }}</div>
        @php $orderPaymentStatus = $placedOrder->invoice?->status ?? 'pendente'; @endphp
        <span class="inline-block mt-3 text-xs px-2 py-1 rounded-full"
              style="background-color: color-mix(in srgb, {{ $orderPaymentStatus === 'pago' ? '#34d399' : '#fbbf24' }} 15%, transparent); color: {{ $orderPaymentStatus === 'pago' ? '#34d399' : '#fbbf24' }};">
            {{ ucfirst($orderPaymentStatus) }}
        </span>
    </div>

    @include('livewire.portal.catalog._placed-order-payment', ['orderPaymentStatus' => $orderPaymentStatus])

    <div class="flex items-center justify-center gap-4">
        <a href="{{ route('portal.orders.show', $placedOrder) }}" class="text-xs underline opacity-60 hover:opacity-100 transition">
            Ver detalhes do pedido
        </a>
        <a href="{{ route('portal.catalog.index') }}" class="text-xs underline opacity-60 hover:opacity-100 transition">
            Continuar comprando
        </a>
    </div>
@endif
