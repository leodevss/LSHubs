<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Pedidos</h1>
        <p class="text-sm text-slate-500 mt-1">{{ $allOrdersCount }} pedido(s) do catálogo.</p>
    </div>

    @php
        $statusLabels = ['novo' => 'Novo', 'preparando' => 'Preparando', 'pronto' => 'Pronto pra retirar', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado'];
        $statusClasses = [
            'novo' => 'bg-sky-500/10 text-sky-400',
            'preparando' => 'bg-amber-500/10 text-amber-400',
            'pronto' => 'bg-violet-500/10 text-violet-400',
            'entregue' => 'bg-emerald-500/10 text-emerald-400',
            'cancelado' => 'bg-red-500/10 text-red-400',
        ];
        $tabs = ['todos' => 'Todos'] + $statusLabels;
    @endphp

    <div class="flex gap-1.5 mb-4 overflow-x-auto pb-1">
        @foreach ($tabs as $value => $label)
            <button type="button" wire:click="setStatusFilter('{{ $value }}')"
                    @class([
                        'shrink-0 text-xs font-medium px-3 py-1.5 rounded-full transition',
                        'bg-slate-100 text-slate-950' => $statusFilter === $value,
                        'bg-white/5 text-slate-400 hover:bg-white/10' => $statusFilter !== $value,
                    ])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
        @forelse ($orders as $order)
            <a href="{{ route('admin.orders.show', $order) }}"
               class="flex items-center gap-3 px-5 py-4 hover:bg-white/[0.03] transition {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                <span class="shrink-0 text-slate-500" title="{{ $order->fulfillment_method === 'entrega' ? 'Entrega' : 'Retirada' }}">
                    @if ($order->fulfillment_method === 'entrega')
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-12H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h1.5m8.625-13.5H16.5v6.75m-9-1.5h6.75" />
                        </svg>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75V21h16.5V9.75M3.75 9.75 5.25 3h13.5l1.5 6.75m-16.5 0h16.5m-16.5 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0" />
                        </svg>
                    @endif
                </span>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium truncate">{{ $order->customer->name }}</div>
                    <div class="text-xs text-slate-500 truncate hidden sm:block">
                        {{ $order->items->sum('quantity') }} item(ns) &middot; {{ $order->created_at->format('d/m/Y') }}
                    </div>
                </div>
                <div class="text-sm font-medium w-24 text-right shrink-0">R$ {{ number_format($order->total_amount, 2, ',', '.') }}</div>
                <span @class([
                    'text-xs font-medium px-2.5 py-1 rounded-full shrink-0 hidden sm:inline-block' => true,
                    'bg-emerald-500/10 text-emerald-400' => $order->invoice?->status === 'pago',
                    'bg-amber-500/10 text-amber-400' => ($order->invoice?->status ?? 'pendente') === 'pendente',
                    'bg-red-500/10 text-red-400' => $order->invoice?->status === 'atrasado',
                ])>
                    {{ ucfirst($order->invoice?->status ?? 'pendente') }}
                </span>
                <span class="text-xs font-medium px-2.5 py-1 rounded-full shrink-0 {{ $statusClasses[$order->status] }}">
                    {{ $statusLabels[$order->status] }}
                </span>
            </a>
        @empty
            <div class="px-5 py-10 text-center text-sm text-slate-500">
                {{ $statusFilter === 'todos' ? 'Nenhum pedido ainda.' : 'Nenhum pedido com esse status.' }}
            </div>
        @endforelse
    </div>
</div>
