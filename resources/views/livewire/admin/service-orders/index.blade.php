@php
    $labels = ['todas' => 'Todas', 'aberta' => 'Abertas', 'em_andamento' => 'Em andamento', 'concluida' => 'Concluídas', 'cancelada' => 'Canceladas'];
    $badge = ['aberta' => ['Aberta', 'bg-sky-50 text-sky-700'], 'em_andamento' => ['Em andamento', 'bg-amber-50 text-amber-700'], 'concluida' => ['Concluída', 'bg-emerald-50 text-emerald-700'], 'cancelada' => ['Cancelada', 'bg-red-50 text-red-600']];
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Ordens de Serviço</h1>
            <p class="text-sm text-neutral-500 mt-1">O histórico que o seu cliente acompanha pela área dele.</p>
        </div>
        <a href="{{ route('admin.service-orders.create') }}" wire:navigate
           class="inline-flex items-center gap-1.5 rounded-xl bg-[#1f9e6b] text-white font-bold px-4 py-2.5 text-sm shadow-sm shadow-emerald-900/10 hover:bg-[#188a5e] transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Nova ordem
        </a>
    </div>

    <div class="sticky top-0 lg:top-2 z-20 -mx-1 px-1 py-2 mb-5 bg-[#f7f8fb]/90 backdrop-blur">
        <div class="relative">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por cliente, serviço ou número..."
                   class="w-full rounded-xl bg-white ring-1 ring-neutral-200 border-0 focus:ring-2 focus:ring-emerald-400/40 pl-10 pr-3.5 py-2.5 text-[16px] sm:text-sm">
        </div>
        <div class="mt-3 flex gap-2 overflow-x-auto" style="scrollbar-width: none;">
            @foreach ($labels as $key => $label)
                <button type="button" wire:click="$set('status', '{{ $key }}')"
                        @class(['shrink-0 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[13px] font-semibold transition',
                                'bg-neutral-900 text-white' => $status === $key,
                                'bg-white ring-1 ring-neutral-200 text-neutral-600 hover:text-neutral-900' => $status !== $key])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-[11px]', 'bg-white/20' => $status === $key, 'bg-neutral-100 text-neutral-500' => $status !== $key])>{{ $counts[$key] ?? 0 }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div wire:loading.class="opacity-60" wire:target="search,status" class="transition-opacity">
        @if ($serviceOrders->isEmpty())
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-14 px-6">
                <p class="text-sm font-bold text-neutral-800">Nenhuma ordem de serviço{{ $status !== 'todas' || $search !== '' ? ' com esse filtro' : '' }}.</p>
            </div>
        @else
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 overflow-hidden divide-y divide-neutral-100 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]">
                @foreach ($serviceOrders as $order)
                    @php([$statusLabel, $statusClass] = $badge[$order->status] ?? [ucfirst($order->status), 'bg-neutral-100 text-neutral-600'])
                    <a href="{{ route('admin.service-orders.show', $order) }}" wire:navigate wire:key="so-{{ $order->id }}" class="group flex items-center gap-3.5 px-4 sm:px-5 py-3.5 hover:bg-neutral-50/70 transition">
                        <span class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-2xl bg-neutral-100 text-neutral-700">
                            <span class="text-[9.5px] font-bold uppercase leading-none text-neutral-400">OS</span>
                            <span class="text-[14px] font-extrabold leading-tight">{{ $order->id }}</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14.5px] font-bold text-neutral-900">{{ $order->customer?->name ?? 'Cliente' }}</span>
                            <span class="block truncate text-[12.5px] text-neutral-500">
                                {{ $order->description ? \Illuminate\Support\Str::limit($order->description, 70) : 'Sem descrição' }}
                            </span>
                        </span>
                        <span class="hidden sm:flex shrink-0 flex-col items-end">
                            @if ($order->value)<span class="text-[14.5px] font-extrabold tabular-nums text-neutral-900">R$ {{ number_format((float) $order->value, 2, ',', '.') }}</span>@endif
                            <span class="text-[11.5px] text-neutral-400">{{ ($order->completed_at ?? $order->scheduled_at ?? $order->created_at)->format('d/m/Y') }}</span>
                        </span>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11.5px] font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="hidden sm:block h-4 w-4 shrink-0 text-neutral-300 group-hover:text-neutral-500 transition"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </a>
                @endforeach
            </div>
            @if ($hasMore)
                <div class="mt-6 flex justify-center" x-data x-init="new IntersectionObserver((e) => { if (e[0].isIntersecting) $wire.loadMore() }, { rootMargin: '300px' }).observe($el)">
                    <button type="button" wire:click="loadMore" class="rounded-xl bg-white ring-1 ring-neutral-200 px-5 py-2.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50">Carregar mais</button>
                </div>
            @endif
        @endif
    </div>
</div>
