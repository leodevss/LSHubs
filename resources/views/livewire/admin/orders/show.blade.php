<div x-data="{ toast: null }" x-on:order-saved.window="toast = 'Pedido atualizado.'; setTimeout(() => toast = null, 2500)">
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.orders.index') }}" class="text-slate-500 hover:text-slate-300 transition">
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
            'bg-emerald-500/10 text-emerald-400' => $paymentStatus === 'pago',
            'bg-amber-500/10 text-amber-400' => $paymentStatus === 'pendente',
            'bg-red-500/10 text-red-400' => $paymentStatus === 'atrasado',
        ])>{{ ucfirst($paymentStatus) }}</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
            @foreach ($order->items as $item)
                <div class="flex items-center gap-4 px-5 py-3.5 {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-medium truncate">{{ $item->product_name }}</div>
                        <div class="text-xs text-slate-500">{{ $item->quantity }} &times; R$ {{ number_format($item->unit_price, 2, ',', '.') }}</div>
                    </div>
                    <div class="text-sm font-medium shrink-0">R$ {{ number_format($item->subtotal(), 2, ',', '.') }}</div>
                </div>
            @endforeach
            <div class="flex items-center justify-between px-5 py-4 bg-black/20">
                <span class="text-sm font-semibold">Total</span>
                <span class="text-sm font-semibold">R$ {{ number_format($order->total_amount, 2, ',', '.') }}</span>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Entrega</h2>
                @if ($order->fulfillment_method === 'entrega')
                    @if ($order->scheduled_slot_starts_at)
                        <p class="text-sm mb-2">{{ $order->scheduled_slot_starts_at->format('d/m/Y H:i') }}</p>
                    @endif
                    <p class="text-xs text-slate-400">
                        {{ $order->delivery_address_line }}, {{ $order->delivery_address_number }} &middot; {{ $order->delivery_address_neighborhood }}<br>
                        {{ $order->delivery_address_city }}/{{ $order->delivery_address_state }} &middot; {{ $order->delivery_address_zip }}
                    </p>
                @else
                    <p class="text-sm">Retirada na loja</p>
                @endif
            </div>

            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Pagamento</h2>
                @if ($order->invoice?->asaas_payment_link)
                    <a href="{{ $order->invoice->asaas_payment_link }}" target="_blank" rel="noopener"
                       class="block text-center rounded-xl ring-1 ring-white/15 px-4 py-2.5 text-sm hover:bg-white/5 transition">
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

            <form wire:submit="save" class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Andamento</h2>
                <select wire:model="status" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 px-3.5 py-2.5 text-sm">
                    <option value="novo">Novo</option>
                    <option value="preparando">Preparando</option>
                    <option value="pronto">Pronto pra retirar</option>
                    <option value="entregue">Entregue</option>
                    <option value="cancelado">Cancelado</option>
                </select>
                <button type="submit" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-4 py-2 text-sm hover:bg-white transition">
                    Salvar
                </button>
                @if ($status === 'cancelado' && $order->status !== 'cancelado')
                    <p class="text-xs text-amber-400">Cancelar devolve o estoque dos itens desse pedido.</p>
                @endif
                @if ($order->customer->phone && $status !== $order->status)
                    <p class="text-xs text-slate-500">O cliente será avisado por WhatsApp dessa mudança.</p>
                @endif
            </form>
        </div>
    </div>

    <div x-show="toast" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed bottom-6 right-6 z-[60] rounded-xl bg-emerald-400 text-emerald-950 text-sm font-medium px-4 py-2.5 shadow-lg shadow-black/30"
         x-text="toast"></div>
</div>
