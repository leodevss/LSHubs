<div x-data="{ toast: null }" x-on:order-saved.window="toast = 'Pedido atualizado.'; setTimeout(() => toast = null, 2500)">
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.orders.index') }}" class="text-slate-500 hover:text-slate-700 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <div class="flex-1">
            <h1 class="text-xl font-semibold tracking-tight">Pedido de {{ $order->customer->name }}</h1>
            <p class="text-sm text-slate-500">{{ $order->created_at->format('d/m/Y \à\s H:i') }}</p>
        </div>
        @php
            $paymentStatus = $order->invoice?->status ?? 'pendente';
        @endphp
        <span @class([
            'text-xs font-medium px-2.5 py-1 rounded-full shrink-0' => true,
            'bg-emerald-500/10 text-emerald-700' => $paymentStatus === 'pago',
            'bg-amber-500/10 text-amber-700' => $paymentStatus === 'pendente',
            'bg-red-500/10 text-red-600' => $paymentStatus === 'atrasado',
        ])>{{ ucfirst($paymentStatus) }}</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 rounded-2xl bg-white ring-1 ring-slate-200 overflow-hidden">
            @foreach ($order->items as $item)
                <div class="flex items-center gap-4 px-5 py-3.5 {{ ! $loop->last ? 'border-b border-slate-200' : '' }}">
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-medium truncate">{{ $item->product_name }}</div>
                        <div class="text-xs text-slate-500">{{ $item->quantity }} &times; R$ {{ number_format($item->unit_price, 2, ',', '.') }}</div>
                    </div>
                    <div class="text-sm font-medium shrink-0">R$ {{ number_format($item->subtotal(), 2, ',', '.') }}</div>
                </div>
            @endforeach
            <div class="flex items-center justify-between px-5 py-4 bg-slate-50">
                <span class="text-sm font-semibold">Total</span>
                <span class="text-sm font-semibold">R$ {{ number_format($order->total_amount, 2, ',', '.') }}</span>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Entrega</h2>
                @if ($order->fulfillment_method === 'entrega')
                    @if ($order->scheduled_slot_starts_at)
                        <p class="text-sm mb-2">{{ $order->scheduled_slot_starts_at->format('d/m/Y H:i') }}</p>
                    @endif
                    <p class="text-xs text-slate-500">
                        {{ $order->delivery_address_line }}, {{ $order->delivery_address_number }}@if($order->delivery_complement) ({{ $order->delivery_complement }})@endif &middot; {{ $order->delivery_address_neighborhood }}<br>
                        {{ $order->delivery_address_city }}/{{ $order->delivery_address_state }} &middot; {{ $order->delivery_address_zip }}
                    </p>
                    @if ($order->delivery_fee > 0)
                        <p class="text-xs text-slate-500 mt-2 pt-2 border-t border-slate-200">
                            Taxa de entrega: <span class="text-slate-700 font-medium">R$ {{ number_format($order->delivery_fee, 2, ',', '.') }}</span>
                            @if ($order->delivery_distance_km)
                                ({{ number_format($order->delivery_distance_km, 1, ',', '.') }} km)
                            @endif
                        </p>
                        @if ($order->delivery_latitude && $order->delivery_longitude)
                            <a href="https://www.google.com/maps/search/?api=1&query={{ $order->delivery_latitude }},{{ $order->delivery_longitude }}" target="_blank" rel="noopener"
                               class="inline-block mt-1.5 text-xs text-emerald-700 hover:text-emerald-900 transition">
                                Abrir localização no mapa
                            </a>
                        @endif
                    @endif
                @else
                    <p class="text-sm">Retirada na loja</p>
                @endif
            </div>

            <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Pagamento</h2>
                @if ($order->invoice?->asaas_payment_link)
                    <a href="{{ $order->invoice->asaas_payment_link }}" target="_blank" rel="noopener"
                       class="block text-center rounded-xl ring-1 ring-slate-200 px-4 py-2.5 text-sm hover:bg-slate-50 transition">
                        Ver link de pagamento
                    </a>
                @else
                    <p class="text-xs text-slate-500">
                        @if ($paymentStatus === 'pago')
                            Pagamento confirmado.
                        @else
                            Nenhum link de cobrança gerado (Asaas não configurado no momento do pedido).
                        @endif
                    </p>
                @endif
            </div>

            <form wire:submit="save" class="rounded-2xl bg-white ring-1 ring-slate-200 p-5 space-y-4">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Andamento</h2>
                @php
                    $steps = ['novo' => 'Recebido', 'preparando' => 'Preparando', 'pronto' => $order->isDelivery() ? 'Saiu pra entrega' : 'Pronto pra retirar', 'entregue' => 'Entregue'];
                    $current = array_search($status, array_keys($steps), true);
                @endphp
                <ol class="space-y-1">
                    @foreach ($steps as $key => $label)
                        @php($i = $loop->index)
                        <li>
                            <button type="button" wire:click="$set('status', '{{ $key }}')"
                                    @class(['flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition',
                                            'bg-emerald-50' => $status === $key,
                                            'hover:bg-slate-50' => $status !== $key])>
                                <span @class(['flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[12px] font-extrabold transition',
                                              'bg-emerald-500 text-white' => $status !== 'cancelado' && $current !== false && $i <= $current,
                                              'bg-slate-100 text-slate-400' => $status === 'cancelado' || $current === false || $i > $current])>
                                    @if ($status !== 'cancelado' && $current !== false && $i < $current)
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                    @else
                                        {{ $i + 1 }}
                                    @endif
                                </span>
                                <span @class(['text-sm', 'font-extrabold text-emerald-800' => $status === $key, 'font-semibold text-slate-600' => $status !== $key])>{{ $label }}</span>
                            </button>
                        </li>
                    @endforeach
                </ol>
                <button type="button" wire:click="$set('status', 'cancelado')"
                        @class(['text-xs font-semibold transition', 'text-red-600' => $status === 'cancelado', 'text-slate-400 hover:text-red-600' => $status !== 'cancelado'])>
                    {{ $status === 'cancelado' ? 'Pedido marcado como cancelado' : 'Cancelar pedido' }}
                </button>
                @if ($status === 'cancelado' && $order->status !== 'cancelado')
                    <p class="text-xs text-amber-700">Cancelar devolve o estoque dos itens desse pedido.</p>
                @endif
                <button type="submit" @disabled($status === $order->status)
                        class="w-full rounded-xl bg-[#1f9e6b] text-white font-bold px-4 py-2.5 text-sm hover:bg-[#188a5e] transition disabled:opacity-40 disabled:cursor-not-allowed">
                    {{ $order->customer->phone && $status !== $order->status ? 'Atualizar e avisar o cliente' : 'Atualizar andamento' }}
                </button>
                @if ($order->customer->phone && $status !== $order->status)
                    <p class="text-center text-[11.5px] text-slate-500">O cliente recebe a novidade no WhatsApp.</p>
                @endif
            </form>
        </div>
    </div>

    <div x-show="toast" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed bottom-24 lg:bottom-6 right-6 z-[60] rounded-xl bg-emerald-400 text-emerald-950 text-sm font-medium px-4 py-2.5 shadow-lg shadow-black/30"
         x-text="toast"></div>
</div>
