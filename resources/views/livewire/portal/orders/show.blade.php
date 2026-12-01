<div class="mt-4">
    <div class="flex items-center justify-between gap-3 mb-3">
        <a href="{{ route('portal.orders.index') }}" class="text-xs opacity-60 hover:opacity-100 transition">&larr; Meus pedidos</a>
        <a href="{{ route('portal.catalog.index') }}"
           style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);"
           class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-medium transition hover:brightness-110">
            Ver catálogo
        </a>
    </div>

    @php
        $paymentStatus = $order->invoice?->status ?? 'pendente';
        $stages = ['novo' => 'Novo', 'preparando' => 'Preparando', 'pronto' => $order->fulfillment_method === 'entrega' ? 'Pronto pra sair' : 'Pronto pra retirar', 'entregue' => 'Entregue'];
        $stageKeys = array_keys($stages);
        $currentIndex = array_search($order->status, $stageKeys, true);
    @endphp

    <div class="rounded-2xl p-6 text-center mb-4"
         style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
        <div class="text-2xl font-semibold">R$ {{ number_format($order->total_amount, 2, ',', '.') }}</div>
        <div class="text-sm opacity-60 mt-1">{{ $order->created_at->translatedFormat('d \d\e M \à\s H:i') }}</div>
        @php
            $paymentColor = match ($paymentStatus) {
                'pago' => '#34d399',
                'atrasado' => '#f87171',
                default => '#fbbf24',
            };
        @endphp
        <span class="inline-block mt-3 text-xs px-2 py-1 rounded-full"
              style="background-color: color-mix(in srgb, {{ $paymentColor }} 15%, transparent); color: {{ $paymentColor }};">
            {{ ucfirst($paymentStatus) }}
        </span>
    </div>

    @if ($order->status === 'cancelado')
        <div class="rounded-2xl p-4 mb-4 text-center bg-red-950 text-red-400 text-sm font-medium">
            Pedido cancelado
        </div>
    @else
        <div class="mb-6">
            <div class="flex items-center">
                @foreach ($stages as $key => $label)
                    <div class="flex-1 flex flex-col items-center">
                        <div class="w-full flex items-center">
                            <div class="flex-1 h-0.5 transition-colors duration-500 {{ $loop->first ? 'opacity-0' : '' }}"
                                 style="background-color: {{ $loop->index <= $currentIndex ? $theme['button'] : 'color-mix(in srgb, '.$theme['foreground'].' 15%, transparent)' }};"></div>
                            <span class="w-2.5 h-2.5 rounded-full shrink-0 transition-colors duration-500"
                                  style="background-color: {{ $loop->index <= $currentIndex ? $theme['button'] : 'color-mix(in srgb, '.$theme['foreground'].' 15%, transparent)' }};"></span>
                            <div class="flex-1 h-0.5 transition-colors duration-500 {{ $loop->last ? 'opacity-0' : '' }}"
                                 style="background-color: {{ $loop->index < $currentIndex ? $theme['button'] : 'color-mix(in srgb, '.$theme['foreground'].' 15%, transparent)' }};"></div>
                        </div>
                        <span class="text-[10px] mt-1.5 text-center opacity-70">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="rounded-2xl p-4 mb-4 space-y-2"
         style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
        @foreach ($order->items as $item)
            <div class="flex items-center justify-between text-sm">
                <span class="opacity-70">{{ $item->quantity }}&times; {{ $item->product_name }}</span>
                <span>R$ {{ number_format($item->subtotal(), 2, ',', '.') }}</span>
            </div>
        @endforeach
    </div>

    <div class="rounded-2xl p-4 mb-4" style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
        @if ($order->fulfillment_method === 'entrega')
            <div class="text-sm font-medium mb-1">Entrega</div>
            @if ($order->scheduled_slot_starts_at)
                <div class="text-xs opacity-70">{{ $order->scheduled_slot_starts_at->translatedFormat('d/m \à\s H:i') }}</div>
            @endif
            <div class="text-xs opacity-70 mt-1">
                {{ $order->delivery_address_line }}, {{ $order->delivery_address_number }}@if($order->delivery_complement) ({{ $order->delivery_complement }})@endif &middot; {{ $order->delivery_address_neighborhood }}<br>
                {{ $order->delivery_address_city }}/{{ $order->delivery_address_state }} &middot; {{ $order->delivery_address_zip }}
            </div>
        @else
            <div class="text-sm font-medium">Retirada na loja</div>
        @endif
    </div>

    @if ($paymentStatus !== 'pago')
        @if ($order->invoice?->asaas_payment_link)
            <div class="space-y-2">
                <a href="{{ $order->invoice->asaas_payment_link }}" target="_blank" rel="noopener"
                   style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                   class="block text-center rounded-xl py-3 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                    Pagar agora
                </a>
                @if ($order->invoice->asaas_boleto_url)
                    <a href="{{ $order->invoice->asaas_boleto_url }}" target="_blank" rel="noopener"
                       style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 35%, transparent);"
                       class="flex items-center justify-center gap-2 rounded-xl py-3 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                        Ver boleto (PDF)
                    </a>
                @endif
            </div>
        @else
            <p class="text-xs opacity-50 text-center">
                @if ($paymentStatus === 'pago')
                    Pagamento confirmado.
                @else
                    O lojista vai combinar o pagamento com você.
                @endif
            </p>
        @endif
    @endif
</div>
