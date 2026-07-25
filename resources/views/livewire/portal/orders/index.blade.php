<div class="mt-4">
    <a href="{{ route('portal.hub') }}" class="text-xs opacity-60 hover:opacity-100 transition inline-block mb-3">&larr; Voltar</a>
    <div class="flex items-center justify-between gap-3 mb-6">
        <h1 class="text-lg font-medium">Meus pedidos</h1>
        <a href="{{ route('portal.catalog.index') }}"
           style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);"
           class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-medium transition hover:brightness-110">
            Ver catálogo
        </a>
    </div>

    @php
        $orderStatusColors = ['novo' => '#38bdf8', 'preparando' => '#fbbf24', 'pronto' => '#a78bfa', 'entregue' => '#34d399', 'cancelado' => '#f87171'];
        $orderStatusLabels = ['novo' => 'Novo', 'preparando' => 'Preparando', 'pronto' => 'Pronto', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado'];
    @endphp

    <div class="space-y-2">
        @forelse ($orders as $order)
            @php
                $paymentStatus = $order->invoice?->status ?? 'pendente';
                $statusColor = $orderStatusColors[$order->status] ?? $theme['foreground'];
                $delay = min($loop->index, 8) * 40;
            @endphp
            <a href="{{ route('portal.orders.show', $order) }}" wire:key="order-{{ $order->id }}"
               class="ardesk-fade-up ardesk-card flex items-center justify-between gap-3 rounded-2xl px-4 py-3.5"
               style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 6%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 3%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                <div class="min-w-0">
                    <div class="text-sm">{{ $order->items->sum('quantity') }} item(ns) &middot; R$ {{ number_format($order->total_amount, 2, ',', '.') }}</div>
                    <div class="text-xs opacity-60 mt-0.5">{{ $order->created_at->translatedFormat('d \d\e M') }} &middot; {{ $order->fulfillment_method === 'entrega' ? 'Entrega' : 'Retirada' }}</div>
                </div>
                <div class="flex flex-col items-end gap-1 shrink-0">
                    <span class="text-[11px] font-medium px-2 py-0.5 rounded-full"
                          style="background-color: color-mix(in srgb, {{ $statusColor }} 15%, transparent); color: {{ $statusColor }};">
                        {{ $orderStatusLabels[$order->status] ?? ucfirst($order->status) }}
                    </span>
                    <span @class([
                        'text-[11px]' => true,
                        'text-emerald-400' => $paymentStatus === 'pago',
                        'text-amber-400' => $paymentStatus === 'pendente',
                        'text-red-400' => $paymentStatus === 'atrasado',
                    ])>{{ ucfirst($paymentStatus) }}</span>
                </div>
            </a>
        @empty
            <div class="rounded-2xl p-8 text-center" style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" class="h-9 w-9 mx-auto opacity-20 mb-2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.836l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.994-4.693 2.602-7.153.083-.335-.17-.66-.516-.66H5.106M7.5 14.25 5.106 5.106M9.75 18.75a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm9 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                </svg>
                <p class="text-sm opacity-50">Nenhum pedido encontrado.</p>
            </div>
        @endforelse
    </div>
</div>
