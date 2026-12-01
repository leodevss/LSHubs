@php
    $statusLabels = ['novo' => 'Novo', 'preparando' => 'Preparando', 'pronto' => 'Pronto pra retirar', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado'];
    $statusStyles = [
        'novo' => 'bg-sky-50 text-sky-700',
        'preparando' => 'bg-amber-50 text-amber-700',
        'pronto' => 'bg-violet-50 text-violet-700',
        'entregue' => 'bg-emerald-50 text-emerald-700',
        'cancelado' => 'bg-red-50 text-red-600',
    ];
    $tabs = ['todos' => 'Todos'] + $statusLabels;
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Pedidos</h1>
            <p class="text-sm text-neutral-500 mt-1">{{ $allOrdersCount }} {{ $allOrdersCount === 1 ? 'pedido feito' : 'pedidos feitos' }} pelo catálogo do seu Hub.</p>
        </div>
        <a href="{{ route('admin.leo', ['q' => 'Tem pedido pendente?']) }}" wire:navigate
           class="inline-flex items-center gap-2 rounded-xl bg-white ring-1 ring-neutral-200 pl-1.5 pr-3.5 py-1.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition">
            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full">
            Perguntar ao Léo
        </a>
    </div>

    <div class="sticky top-0 lg:top-2 z-20 -mx-1 px-1 py-2 mb-5 bg-[#f7f8fb]/90 backdrop-blur">
        <div class="relative">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por cliente ou número do pedido..."
                   class="w-full rounded-xl bg-white ring-1 ring-neutral-200 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none pl-10 pr-3.5 py-2.5 text-[16px] sm:text-sm transition">
        </div>
        <div class="mt-3 flex gap-2 overflow-x-auto" style="scrollbar-width: none;">
            @foreach ($tabs as $value => $label)
                <button type="button" wire:click="setStatusFilter('{{ $value }}')"
                        @class(['shrink-0 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[13px] font-semibold transition',
                                'bg-neutral-900 text-white' => $statusFilter === $value,
                                'bg-white ring-1 ring-neutral-200 text-neutral-600 hover:text-neutral-900' => $statusFilter !== $value])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-[11px]', 'bg-white/20' => $statusFilter === $value, 'bg-neutral-100 text-neutral-500' => $statusFilter !== $value])>{{ $counts[$value] ?? 0 }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div wire:loading.class="opacity-60" wire:target="search,setStatusFilter" class="transition-opacity">
        @if ($orders->isEmpty())
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-14 px-6">
                <p class="text-sm font-bold text-neutral-800">{{ $statusFilter === 'todos' && $search === '' ? 'Nenhum pedido ainda.' : 'Nenhum pedido com esse filtro.' }}</p>
                <p class="mt-1 text-sm text-neutral-500">Os pedidos aparecem aqui assim que um cliente compra pelo catálogo do seu Hub.</p>
            </div>
        @else
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 overflow-hidden divide-y divide-neutral-100 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]">
                @foreach ($orders as $order)
                    @php($payment = $order->invoice?->status ?? 'pendente')
                    <a href="{{ route('admin.orders.show', $order) }}" wire:navigate wire:key="o-{{ $order->id }}"
                       class="group flex items-center gap-3.5 px-4 sm:px-5 py-3.5 hover:bg-neutral-50/70 transition">
                        <span class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-2xl bg-neutral-100 text-neutral-700">
                            <span class="text-[9.5px] font-bold uppercase leading-none text-neutral-400">nº</span>
                            <span class="text-[14px] font-extrabold leading-tight">{{ $order->id }}</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14.5px] font-bold text-neutral-900">{{ $order->customer?->name ?? 'Cliente' }}</span>
                            <span class="mt-0.5 flex items-center gap-1.5 truncate text-[12.5px] text-neutral-500">
                                <span>{{ $order->items->sum('quantity') }} {{ $order->items->sum('quantity') === 1 ? 'item' : 'itens' }}</span>
                                <span>·</span>
                                <span>{{ $order->isDelivery() ? 'Entrega' : 'Retirada' }}</span>
                                <span>·</span>
                                <span>{{ $order->created_at->format('d/m H:i') }}</span>
                            </span>
                        </span>
                        <span class="hidden sm:flex shrink-0 flex-col items-end gap-1">
                            <span class="text-[15px] font-extrabold tabular-nums text-neutral-900">R$ {{ number_format($order->total_amount, 2, ',', '.') }}</span>
                            <span @class(['text-[11px] font-bold', 'text-emerald-600' => $payment === 'pago', 'text-amber-600' => $payment === 'pendente', 'text-red-600' => $payment === 'atrasado'])>
                                {{ ['pago' => 'Pago', 'pendente' => 'Aguardando pagamento', 'atrasado' => 'Pagamento atrasado'][$payment] ?? ucfirst($payment) }}
                            </span>
                        </span>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11.5px] font-bold {{ $statusStyles[$order->status] ?? 'bg-neutral-100 text-neutral-600' }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="hidden sm:block h-4 w-4 shrink-0 text-neutral-300 group-hover:text-neutral-500 transition"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </a>
                @endforeach
            </div>

            @if ($hasMore)
                <div class="mt-6 flex justify-center" x-data x-init="new IntersectionObserver((e) => { if (e[0].isIntersecting) $wire.loadMore() }, { rootMargin: '300px' }).observe($el)">
                    <button type="button" wire:click="loadMore" class="rounded-xl bg-white ring-1 ring-neutral-200 px-5 py-2.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50">
                        <span wire:loading.remove wire:target="loadMore">Carregar mais</span>
                        <span wire:loading wire:target="loadMore">Carregando...</span>
                    </button>
                </div>
            @endif
        @endif
    </div>
</div>
