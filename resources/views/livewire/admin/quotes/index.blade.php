<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Orçamentos</h1>
            <p class="text-sm text-neutral-500 mt-1">{{ $totalCount }} {{ $totalCount === 1 ? 'orçamento' : 'orçamentos' }} · gere o PDF e mande pro cliente.</p>
        </div>
        <a href="{{ route('admin.quotes.create') }}" wire:navigate
           class="inline-flex items-center gap-1.5 rounded-xl bg-[#1f9e6b] text-white font-bold px-4 py-2.5 text-sm shadow-sm shadow-emerald-900/10 hover:bg-[#188a5e] transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Novo orçamento
        </a>
    </div>

    <div class="relative mb-5">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por cliente, local ou item..."
               class="w-full rounded-xl bg-white ring-1 ring-neutral-200 border-0 focus:ring-2 focus:ring-emerald-400/40 pl-10 pr-3.5 py-2.5 text-[16px] sm:text-sm">
    </div>

    <div wire:loading.class="opacity-60" wire:target="search" class="transition-opacity">
        @if ($quotes->isEmpty())
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-14 px-6">
                <p class="text-sm font-bold text-neutral-800">{{ $search !== '' ? 'Nenhum orçamento encontrado.' : 'Nenhum orçamento criado ainda.' }}</p>
                @if ($search === '')<a href="{{ route('admin.quotes.create') }}" wire:navigate class="mt-4 inline-block rounded-xl bg-[#1f9e6b] px-5 py-2.5 text-sm font-bold text-white">Criar orçamento</a>@endif
            </div>
        @else
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 overflow-hidden divide-y divide-neutral-100 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]">
                @foreach ($quotes as $quote)
                    <a href="{{ route('admin.quotes.show', $quote) }}" wire:navigate wire:key="q-{{ $quote->id }}" class="group flex items-center gap-3.5 px-4 sm:px-5 py-3.5 hover:bg-neutral-50/70 transition">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-600">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14.5px] font-bold text-neutral-900">{{ $quote->client_name }}</span>
                            <span class="block truncate text-[12.5px] text-neutral-500">
                                {{ $quote->created_at->format('d/m/Y') }} · {{ $quote->items->count() }} {{ $quote->items->count() === 1 ? 'item' : 'itens' }}{{ $quote->client_location ? ' · '.$quote->client_location : '' }}
                            </span>
                        </span>
                        <span class="shrink-0 text-[15px] font-extrabold tabular-nums text-neutral-900">R$ {{ $quote->total() }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-neutral-300 group-hover:text-neutral-500 transition"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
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
