@php
    $palette = ['#10b981', '#0ea5e9', '#6366f1', '#ec4899', '#f59e0b', '#14b8a6', '#8b5cf6', '#ef4444'];
    $phoneFmt = function (?string $p) {
        $d = preg_replace('/\D/', '', (string) $p);
        if (strlen($d) >= 12 && str_starts_with($d, '55')) { $d = substr($d, 2); }
        return match (strlen($d)) { 11 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7)), 10 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6)), default => $p };
    };
    $labels = ['todos' => 'Todos', 'ativos' => 'Ativos', 'inativos' => 'Inativos', 'devendo' => 'Com atraso'];
@endphp
<div>
    {{-- Cabeçalho --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Clientes</h1>
            <p class="text-sm text-neutral-500 mt-1">{{ $totalCount }} {{ $totalCount === 1 ? 'cliente cadastrado' : 'clientes cadastrados' }}.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.leo', ['q' => 'Quero cadastrar um cliente']) }}" wire:navigate
               class="hidden sm:inline-flex items-center gap-2 rounded-xl bg-white ring-1 ring-neutral-200 pl-1.5 pr-3.5 py-1.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full">
                Cadastrar com o Léo
            </a>
            <a href="{{ route('admin.customers.create') }}" wire:navigate
               class="inline-flex items-center gap-1.5 rounded-xl bg-[#1f9e6b] text-white font-bold px-4 py-2.5 text-sm shadow-sm shadow-emerald-900/10 hover:bg-[#188a5e] transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                Novo cliente
            </a>
        </div>
    </div>

    {{-- Ferramentas --}}
    <div class="sticky top-0 lg:top-2 z-20 -mx-1 px-1 py-2 mb-5 bg-[#f7f8fb]/90 backdrop-blur">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por nome, CPF ou telefone..."
                       class="w-full rounded-xl bg-white ring-1 ring-neutral-200 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none pl-10 pr-3.5 py-2.5 text-[16px] sm:text-sm transition">
            </div>
            <select wire:model.live="sort" class="rounded-xl bg-white ring-1 ring-neutral-200 border-0 py-2.5 pl-3 pr-8 text-sm font-medium text-neutral-700 focus:ring-2 focus:ring-emerald-400/40">
                <option value="recentes">Mais recentes</option>
                <option value="nome">Nome (A-Z)</option>
            </select>
        </div>
        <div class="mt-3 flex gap-2 overflow-x-auto" style="scrollbar-width: none;">
            @foreach ($counts as $key => $count)
                <button type="button" wire:click="$set('status', '{{ $key }}')"
                        @class(['shrink-0 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[13px] font-semibold transition',
                                'bg-neutral-900 text-white' => $status === $key,
                                'bg-white ring-1 ring-neutral-200 text-neutral-600 hover:text-neutral-900' => $status !== $key])>
                    @if ($key === 'devendo')<span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>@endif
                    {{ $labels[$key] }}
                    <span @class(['rounded-full px-1.5 text-[11px]', 'bg-white/20' => $status === $key, 'bg-neutral-100 text-neutral-500' => $status !== $key])>{{ $count }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div wire:loading.class="opacity-60" wire:target="search,status,sort" class="transition-opacity">
        @if ($customers->isEmpty())
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-16 px-6">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-7 w-7"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.63M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                </span>
                @if ($search !== '' || $status !== 'todos')
                    <p class="text-sm font-bold text-neutral-800">Nenhum cliente encontrado</p>
                    <button type="button" wire:click="$set('search', ''); $set('status', 'todos')" class="mt-2 text-sm font-semibold text-emerald-700 hover:underline">Limpar filtros</button>
                @else
                    <p class="text-base font-bold text-neutral-800">Nenhum cliente ainda</p>
                    <p class="text-sm text-neutral-500 mt-1">Cadastre o primeiro — ou peça pro Léo.</p>
                    <a href="{{ route('admin.customers.create') }}" wire:navigate class="mt-5 inline-block rounded-xl bg-[#1f9e6b] text-white px-5 py-2.5 text-sm font-bold">Cadastrar cliente</a>
                @endif
            </div>
        @else
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 overflow-hidden divide-y divide-neutral-100 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]">
                @foreach ($customers as $customer)
                    @php($color = $palette[$customer->id % count($palette)])
                    @php($wa = preg_replace('/\D/', '', (string) $customer->phone))
                    <div wire:key="c-{{ $customer->id }}" class="group flex items-center gap-3.5 px-4 sm:px-5 py-3.5 hover:bg-neutral-50/70 transition">
                        <a href="{{ route('admin.customers.show', $customer) }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3.5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[15px] font-extrabold {{ $customer->active ? '' : 'opacity-50' }}"
                                  style="background-color: color-mix(in srgb, {{ $color }} 14%, white); color: {{ $color }};">
                                {{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}
                            </span>
                            <span class="min-w-0">
                                <span class="flex items-center gap-2">
                                    <span class="truncate text-[14.5px] font-bold text-neutral-900">{{ $customer->name }}</span>
                                    @unless ($customer->active)<span class="shrink-0 rounded-full bg-neutral-100 px-2 py-0.5 text-[10.5px] font-bold text-neutral-500">Inativo</span>@endunless
                                </span>
                                <span class="block truncate text-[12.5px] text-neutral-500">
                                    {{ $customer->phone ? $phoneFmt($customer->phone) : 'Sem telefone' }}{{ $customer->address_city ? ' · '.$customer->address_city : '' }}
                                </span>
                            </span>
                        </a>
                        @if ($hasInvoicing && ($customer->overdue_amount ?? 0) > 0)
                            <span class="hidden sm:inline-flex shrink-0 items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-[12px] font-bold text-red-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                R$ {{ number_format((float) $customer->overdue_amount, 2, ',', '.') }} em atraso
                            </span>
                        @elseif ($hasInvoicing && ($customer->open_count ?? 0) > 0)
                            <span class="hidden sm:inline-flex shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-[12px] font-bold text-amber-700">{{ $customer->open_count }} em aberto</span>
                        @endif
                        @if ($wa)
                            <a href="https://wa.me/{{ strlen($wa) <= 11 ? '55'.$wa : $wa }}" target="_blank" rel="noopener" aria-label="Chamar no WhatsApp"
                               class="shrink-0 flex h-9 w-9 items-center justify-center rounded-full text-[#25D366] hover:bg-emerald-50 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M12.04 2c-5.46 0-9.9 4.44-9.9 9.9 0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.87 9.87 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.44 9.9-9.9 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm5.78 14.13c-.24.68-1.4 1.32-1.93 1.37-.5.05-.98.24-3.34-.7-2.85-1.14-4.62-4.07-4.76-4.26-.14-.19-1.14-1.51-1.14-2.88 0-1.37.72-2.04.97-2.32.25-.28.55-.35.73-.35.19 0 .37 0 .53.01.17.01.4-.06.62.48.24.58.81 2 .88 2.14.07.14.12.31.02.5-.1.19-.15.31-.29.48-.14.17-.3.37-.43.5-.14.14-.29.29-.13.57.17.28.75 1.24 1.61 2.01 1.11 1 2.04 1.31 2.32 1.45.28.14.44.12.6-.07.17-.19.71-.83.9-1.11.19-.29.38-.24.63-.14.26.1 1.65.78 1.93.92.28.14.47.21.53.33.07.12.07.68-.17 1.36Z" /></svg>
                            </a>
                        @endif
                        <a href="{{ route('admin.customers.show', $customer) }}" wire:navigate class="shrink-0 text-neutral-300 group-hover:text-neutral-500 transition" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                        </a>
                    </div>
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
