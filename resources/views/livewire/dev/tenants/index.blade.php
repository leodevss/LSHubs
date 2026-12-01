@php
    $filters = ['' => 'Todos', 'pagante' => 'Pagantes', 'teste' => 'Em teste', 'vencido' => 'Vencidos', 'suspenso' => 'Suspensos'];
    $palette = ['#10b981', '#0ea5e9', '#6366f1', '#ec4899', '#f59e0b', '#14b8a6', '#8b5cf6', '#ef4444'];
@endphp
<div>
    <x-dev.header title="Lojistas" :subtitle="$counts[''].' '.($counts[''] === 1 ? 'loja' : 'lojas').' na plataforma · R$ '.number_format($mrr, 2, ',', '.').' de MRR'">
        <a href="{{ route('dev.tenants.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d7a5f] px-4 py-2.5 text-sm font-semibold text-white transition hover:brightness-110">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Novo lojista
        </a>
    </x-dev.header>

    {{-- Busca + filtros --}}
    <div class="mb-4 space-y-3">
        <div class="relative">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por nome, endereço, tipo ou e-mail..."
                   class="w-full rounded-xl border-0 bg-white py-2.5 pl-10 pr-3.5 text-[16px] ring-1 ring-neutral-200 transition focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm">
        </div>
        <div class="-mx-4 flex gap-1.5 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0 [scrollbar-width:none]">
            @foreach ($filters as $key => $label)
                <button type="button" wire:click="$set('filter', '{{ $key }}')"
                        @class(['flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[13px] font-semibold transition',
                                'bg-neutral-900 text-white' => $filter === $key,
                                'bg-white text-neutral-600 ring-1 ring-neutral-200 hover:ring-neutral-300' => $filter !== $key])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-[11px]', 'bg-white/20' => $filter === $key, 'bg-neutral-100 text-neutral-500' => $filter !== $key])>{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div wire:loading.class="opacity-60" class="transition-opacity">
        @if ($tenants->isEmpty())
            <div class="rounded-2xl bg-white px-6 py-14 text-center ring-1 ring-neutral-200">
                <p class="text-sm font-semibold text-neutral-800">{{ $search || $filter ? 'Nenhuma loja com esse filtro.' : 'Nenhum lojista cadastrado ainda.' }}</p>
                @if ($search || $filter)
                    <button type="button" wire:click="$set('filter', ''); $set('search', '')" class="mt-2 text-sm font-semibold text-emerald-700 hover:underline">Limpar filtros</button>
                @endif
            </div>
        @else
            <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                @foreach ($tenants as $tenant)
                    @php
                        $admin = $tenant->users->first();
                        $access = \App\Livewire\Dev\Tenants\Index::access($tenant);
                        $color = $palette[$tenant->id % count($palette)];
                    @endphp
                    <a href="{{ route('dev.tenants.edit', $tenant) }}" wire:key="t-{{ $tenant->id }}"
                       class="group flex items-center gap-3.5 px-4 py-3.5 transition hover:bg-neutral-50 sm:px-5 {{ ! $loop->last ? 'border-b border-neutral-100' : '' }}">
                        @if ($tenant->logoUrl())
                            <img src="{{ $tenant->logoUrl() }}" alt="" class="h-11 w-11 shrink-0 rounded-xl object-cover ring-1 ring-neutral-200">
                        @else
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-base font-extrabold" style="background-color: color-mix(in srgb, {{ $color }} 14%, white); color: {{ $color }};">{{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}</span>
                        @endif
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="truncate text-[15px] font-bold text-neutral-900">{{ $tenant->name }}</span>
                                @if ($tenant->status === 'suspended')
                                    <x-dev.pill tone="bad">Suspenso</x-dev.pill>
                                @endif
                            </span>
                            <span class="mt-0.5 block truncate text-xs text-neutral-500">
                                {{ $tenant->subdomain }}.{{ config('ardesk.base_domain') }}
                                @if ($tenant->business_type) · {{ $tenant->business_type }} @endif
                            </span>
                            <span class="mt-1.5 flex flex-wrap items-center gap-1.5 md:hidden">
                                <x-dev.pill :tone="$access['tone']">{{ $access['label'] }}{{ $access['detail'] ? ' · '.$access['detail'] : '' }}</x-dev.pill>
                            </span>
                        </span>

                        <span class="hidden w-44 shrink-0 md:block">
                            <x-dev.pill :tone="$access['tone']">{{ $access['label'] }}</x-dev.pill>
                            @if ($access['detail'])
                                <span class="mt-1 block text-[11.5px] text-neutral-400">{{ $access['detail'] }}</span>
                            @endif
                        </span>
                        <span class="hidden w-36 shrink-0 lg:block">
                            <span class="block text-[13px] font-semibold text-neutral-700">{{ $tenant->planName() }}</span>
                            <span class="block text-[11.5px] text-neutral-400">{{ $tenant->isLifetime() ? 'sem mensalidade' : 'R$ '.number_format($tenant->monthlyPrice(), 2, ',', '.').'/mês' }}</span>
                        </span>
                        <span class="hidden w-20 shrink-0 text-right sm:block">
                            <span class="block text-[15px] font-bold tabular-nums text-neutral-800">{{ $tenant->customers_count }}</span>
                            <span class="block text-[11px] text-neutral-400">{{ $tenant->customers_count === 1 ? 'cliente' : 'clientes' }}</span>
                        </span>
                        <span class="hidden w-40 shrink-0 xl:block">
                            @if ($admin)
                                <span class="block truncate text-[13px] font-medium text-neutral-700">{{ $admin->name }}</span>
                                <span class="block truncate text-[11.5px] text-neutral-400">{{ $admin->email }}</span>
                            @else
                                <span class="block text-[12px] text-neutral-400">Sem admin</span>
                            @endif
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-neutral-300 transition group-hover:text-neutral-500"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
