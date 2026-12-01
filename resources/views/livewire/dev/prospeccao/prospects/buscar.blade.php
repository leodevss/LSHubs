@php
    $input = 'w-full rounded-xl border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] ring-1 ring-neutral-200 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm';
@endphp
<div x-data="{ toast: '' }" x-on:prospect-importado.window="toast = $event.detail.mensagem; setTimeout(() => toast = '', 2500)">
    <x-dev.header title="Buscar locais" subtitle="Busca no Google por ramo e cidade. Revise antes de importar." :back="route('dev.prospeccao.prospects.index')" />

    <form wire:submit="buscar" class="mb-5 overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
        <div class="grid gap-3 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end sm:p-5">
            <div>
                <label class="mb-1.5 block text-[13px] font-semibold text-neutral-800">Ramo</label>
                <select wire:model="segmento" class="{{ $input }}">
                    @foreach ($segmentos as $value => $segLabel)
                        <option value="{{ $value }}">{{ $segLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-[13px] font-semibold text-neutral-800">Cidade</label>
                <input type="text" wire:model="cidade" placeholder="ex: Campinas" class="{{ $input }}">
                @error('cidade') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="buscar" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-[#0d7a5f] px-5 py-2.5 text-sm font-semibold text-white transition hover:brightness-110 disabled:opacity-60">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                <span wire:loading.remove wire:target="buscar">Buscar</span>
                <span wire:loading wire:target="buscar">Buscando...</span>
            </button>
        </div>
    </form>

    @if ($erro)
        <div class="mb-5 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $erro }}</div>
    @endif

    @if ($resultados)
        <p class="mb-2 px-1 text-[11px] font-extrabold uppercase tracking-[0.14em] text-neutral-400">{{ count($resultados) }} {{ count($resultados) === 1 ? 'local encontrado' : 'locais encontrados' }}</p>
    @endif

    <div class="space-y-2.5" wire:loading.class="opacity-40" wire:target="buscar">
        @forelse ($resultados as $lugar)
            <div wire:key="l-{{ $lugar['place_id'] }}" class="flex items-center gap-4 rounded-2xl bg-white p-4 ring-1 ring-neutral-200 sm:p-5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[15px] font-bold">{{ $lugar['nome'] }}</p>
                    @if ($lugar['endereco'])
                        <p class="mt-0.5 truncate text-xs text-neutral-500">{{ $lugar['endereco'] }}</p>
                    @endif
                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                        @if ($lugar['telefone'])
                            <span class="text-[13px] font-medium text-neutral-700">{{ $lugar['telefone'] }}</span>
                        @else
                            <x-dev.pill tone="warn">Sem telefone no Google</x-dev.pill>
                        @endif
                        @if ($lugar['website'])
                            <a href="{{ $lugar['website'] }}" target="_blank" rel="noopener" class="max-w-[220px] truncate text-xs font-semibold text-sky-700 hover:underline">{{ preg_replace('#^https?://(www\.)?#', '', $lugar['website']) }}</a>
                        @endif
                    </div>
                </div>
                @if ($lugar['ja_cadastrado'])
                    <x-dev.pill tone="ok">Já cadastrado</x-dev.pill>
                @else
                    <button type="button" wire:click="importar('{{ $lugar['place_id'] }}')" wire:loading.attr="disabled" class="shrink-0 rounded-xl bg-[#0d7a5f] px-4 py-2.5 text-sm font-semibold text-white transition hover:brightness-110">Importar</button>
                @endif
            </div>
        @empty
            @if ($jaBuscou && ! $erro)
                <div class="rounded-2xl bg-white px-6 py-12 text-center text-sm text-neutral-500 ring-1 ring-neutral-200">Nenhum local encontrado pra esse ramo/cidade.</div>
            @elseif (! $jaBuscou)
                <div class="rounded-2xl bg-white px-6 py-12 text-center ring-1 ring-neutral-200">
                    <p class="text-sm font-semibold text-neutral-800">Escolha o ramo e a cidade pra buscar.</p>
                    <p class="mt-1 text-sm text-neutral-500">Os resultados aparecem aqui e você importa só os que interessarem.</p>
                </div>
            @endif
        @endforelse
    </div>

    <div x-show="toast" x-cloak x-transition class="fixed bottom-24 left-1/2 z-[60] -translate-x-1/2 rounded-full bg-neutral-900 px-4 py-2.5 text-sm font-semibold text-white shadow-xl lg:bottom-6" x-text="toast"></div>
</div>
