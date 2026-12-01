@php
    $temp = ['quente' => ['🔥', 'bad'], 'morno' => ['☀️', 'warn'], 'frio' => ['❄️', 'info']];
    $statusTone = ['novo' => 'info', 'abordado' => 'muted', 'respondeu' => 'info', 'interessado' => 'warn', 'negociando' => 'violet', 'fechado' => 'ok', 'recusou' => 'bad', 'sem_resposta' => 'muted'];
    $palette = ['#10b981', '#0ea5e9', '#6366f1', '#ec4899', '#f59e0b', '#14b8a6', '#8b5cf6', '#ef4444'];
    $select = 'rounded-xl border-0 bg-white py-2.5 pl-3.5 pr-9 text-sm font-medium text-neutral-700 ring-1 ring-neutral-200 focus:outline-none focus:ring-2 focus:ring-emerald-400/40';
    $temFiltro = $status || $segmento || $cidade || $temperatura || $busca;
@endphp
<div>
    <x-dev.header title="Prospects" :subtitle="$prospects->total().' '.($prospects->total() === 1 ? 'prospect cadastrado' : 'prospects cadastrados').'.'">
        <a href="{{ route('dev.prospeccao.prospects.buscar') }}" class="rounded-xl bg-white px-3.5 py-2.5 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-200 transition hover:ring-neutral-300">Buscar locais</a>
        <a href="{{ route('dev.prospeccao.prospects.importar') }}" class="rounded-xl bg-white px-3.5 py-2.5 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-200 transition hover:ring-neutral-300">Importar CSV</a>
        <a href="{{ route('dev.prospeccao.prospects.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d7a5f] px-4 py-2.5 text-sm font-semibold text-white transition hover:brightness-110">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Novo prospect
        </a>
    </x-dev.header>

    {{-- Busca e filtros --}}
    <div class="mb-4 space-y-2.5">
        <div class="relative">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Buscar por nome..."
                   class="w-full rounded-xl border-0 bg-white py-2.5 pl-10 pr-3.5 text-[16px] ring-1 ring-neutral-200 transition focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm">
        </div>
        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0 [scrollbar-width:none]">
            <select wire:model.live="status" class="{{ $select }} shrink-0">
                <option value="">Status: todos</option>
                @foreach (\App\Models\Prospect::statuses() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="segmento" class="{{ $select }} shrink-0">
                <option value="">Segmento: todos</option>
                @foreach (\App\Models\Prospect::segmentos() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="cidade" class="{{ $select }} shrink-0">
                <option value="">Cidade: todas</option>
                @foreach ($cidades as $c)
                    <option value="{{ $c }}">{{ $c }}</option>
                @endforeach
            </select>
            <select wire:model.live="temperatura" class="{{ $select }} shrink-0">
                <option value="">Temperatura: todas</option>
                @foreach (\App\Models\Prospect::temperaturas() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @if ($temFiltro)
                <button type="button" wire:click="$set('status', ''); $set('segmento', ''); $set('cidade', ''); $set('temperatura', ''); $set('busca', '')" class="shrink-0 px-2 text-sm font-semibold text-emerald-700 hover:underline">Limpar</button>
            @endif
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200" wire:loading.class="opacity-60">
        @forelse ($prospects as $prospect)
            @php
                $color = $palette[$prospect->id % count($palette)];
            @endphp
            <a href="{{ route('dev.prospeccao.prospects.show', $prospect) }}" wire:key="pr-{{ $prospect->id }}"
               class="group flex items-center gap-3.5 px-4 py-3.5 transition hover:bg-neutral-50 sm:px-5 {{ ! $loop->last ? 'border-b border-neutral-100' : '' }}">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold" style="background-color: color-mix(in srgb, {{ $color }} 14%, white); color: {{ $color }};">{{ mb_strtoupper(mb_substr($prospect->nome_negocio, 0, 1)) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[14.5px] font-bold text-neutral-900">{{ $prospect->nome_negocio }}</span>
                    <span class="block truncate text-xs text-neutral-500">{{ \App\Models\Prospect::segmentos()[$prospect->segmento] }} · {{ $prospect->cidade ?: 'sem cidade' }}</span>
                    <span class="mt-1.5 flex flex-wrap gap-1.5 sm:hidden">
                        <x-dev.pill :tone="$statusTone[$prospect->status] ?? 'muted'">{{ \App\Models\Prospect::statuses()[$prospect->status] }}</x-dev.pill>
                        <x-dev.pill :tone="$temp[$prospect->temperatura][1] ?? 'info'">{{ $temp[$prospect->temperatura][0] ?? '' }} {{ \App\Models\Prospect::temperaturas()[$prospect->temperatura] }}</x-dev.pill>
                    </span>
                </span>
                <span class="hidden w-32 shrink-0 sm:block"><x-dev.pill :tone="$statusTone[$prospect->status] ?? 'muted'">{{ \App\Models\Prospect::statuses()[$prospect->status] }}</x-dev.pill></span>
                <span class="hidden w-28 shrink-0 sm:block"><x-dev.pill :tone="$temp[$prospect->temperatura][1] ?? 'info'">{{ $temp[$prospect->temperatura][0] ?? '' }} {{ \App\Models\Prospect::temperaturas()[$prospect->temperatura] }}</x-dev.pill></span>
                <span class="hidden w-28 shrink-0 text-right md:block">
                    @if ($prospect->data_proximo_followup)
                        <span @class(['block text-[13px] font-semibold', 'text-amber-600' => $prospect->followupVencido(), 'text-neutral-600' => ! $prospect->followupVencido()])>{{ $prospect->data_proximo_followup->format('d/m/Y') }}</span>
                        <span class="block text-[11px] text-neutral-400">{{ $prospect->followupVencido() ? 'follow-up vencido' : 'próximo contato' }}</span>
                    @else
                        <span class="text-[13px] text-neutral-300">—</span>
                    @endif
                </span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-neutral-300 transition group-hover:text-neutral-500"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
            </a>
        @empty
            <div class="px-6 py-14 text-center">
                <p class="text-sm font-semibold text-neutral-800">Nenhum prospect encontrado.</p>
                <p class="mt-1 text-sm text-neutral-500">{{ $temFiltro ? 'Tente tirar algum filtro.' : 'Comece buscando locais ou cadastrando um.' }}</p>
            </div>
        @endforelse
        @if ($prospects->hasPages())
            <div class="border-t border-neutral-100 px-5 py-3">{{ $prospects->links() }}</div>
        @endif
    </div>
</div>
