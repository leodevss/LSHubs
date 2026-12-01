<div x-data="{ modalOpen: false }">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Portfólio</h1>
            <p class="text-sm text-neutral-500 mt-1">Trabalhos com fotos ou guias explicativos (preços, como funciona, dúvidas). {{ $totalCount }} publicado(s).</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ \App\Support\TenantContext::current()->publicUrl('portal.portfolio.index') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 rounded-xl bg-white ring-1 ring-neutral-200 px-3.5 py-2.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition">
                Ver página
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 3L21 3m0 0h-5.25M21 3v5.25" /></svg>
            </a>
            <button type="button" @click="modalOpen = true"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#1f9e6b] text-white font-bold px-4 py-2.5 text-sm shadow-sm shadow-emerald-900/10 hover:bg-[#188a5e] transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                Novo
            </button>
        </div>
    </div>

    @if ($totalCount > 8)
        <div class="relative mb-4 max-w-md">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Buscar pelo título..."
                   class="w-full rounded-xl bg-white ring-1 ring-neutral-200 border-0 focus:ring-2 focus:ring-emerald-400/40 pl-10 pr-3.5 py-2.5 text-[16px] sm:text-sm">
        </div>
    @endif

    @if ($items->isEmpty())
        <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-16 px-6">
            @if ($search !== '')
                <p class="text-base font-bold text-neutral-800">Nada encontrado pra "{{ $search }}"</p>
                <button type="button" wire:click="$set('search', '')" class="mt-2 text-sm font-semibold text-emerald-700 underline">Limpar busca</button>
            @else
                <p class="text-base font-bold text-neutral-800">Seu portfólio está vazio</p>
                <p class="text-sm text-neutral-500 mt-1 max-w-sm mx-auto">Publique fotos de trabalhos (antes e depois fica ótimo) ou guias como "Como funciona a locação" e "Tabela de preços".</p>
                <button type="button" @click="modalOpen = true" class="mt-5 rounded-xl bg-[#1f9e6b] text-white px-5 py-2.5 text-sm font-bold">Criar o primeiro</button>
            @endif
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($items as $item)
                <div wire:key="pf-{{ $item->id }}" class="group overflow-hidden rounded-3xl bg-white ring-1 ring-neutral-200/70 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)] transition {{ $item->active ? '' : 'opacity-60' }}">
                    <a href="{{ route('admin.portfolio.edit', $item) }}" wire:navigate class="block">
                        <div class="relative aspect-[16/10] overflow-hidden bg-neutral-100">
                            @if ($item->photoUrl())
                                <img src="{{ $item->photoThumbUrl() }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-emerald-50 to-neutral-100 text-4xl font-black text-emerald-700/40">{{ mb_substr($item->title, 0, 1) }}</div>
                            @endif
                            <span class="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-bold text-neutral-700 backdrop-blur">
                                {{ mb_strlen((string) $item->description) >= 160 ? 'Guia' : 'Trabalho' }}@if (count($item->photoUrls()) > 1) · {{ count($item->photoUrls()) }} fotos @endif
                            </span>
                        </div>
                        <div class="px-4 pt-3.5">
                            <p class="truncate text-[15px] font-bold text-neutral-900">{{ $item->title }}</p>
                            <p class="mt-0.5 text-[12.5px] leading-snug text-neutral-500 line-clamp-2 min-h-[2.2em]">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $item->description), 140) ?: 'Sem descrição' }}</p>
                        </div>
                    </a>
                    <div class="flex items-center gap-1 px-3 pb-3 pt-3">
                        <button type="button" wire:click="toggleActive({{ $item->id }})" class="flex items-center gap-2 rounded-xl px-2 py-1.5 text-[12.5px] font-semibold text-neutral-600 hover:bg-neutral-50" aria-label="Publicar ou ocultar">
                            <span @class(['relative inline-flex h-5 w-9 rounded-full transition', 'bg-emerald-500' => $item->active, 'bg-neutral-300' => ! $item->active])>
                                <span @class(['absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all', 'left-[1.125rem]' => $item->active, 'left-0.5' => ! $item->active])></span>
                            </span>
                            {{ $item->active ? 'Publicado' : 'Oculto' }}
                        </button>
                        <div class="ml-auto flex items-center gap-0.5">
                            @if ($search === '')
                                <button type="button" wire:click="moveUp({{ $item->id }})" aria-label="Mover pra frente" class="rounded-lg p-2 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-900 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" /></svg>
                                </button>
                                <button type="button" wire:click="moveDown({{ $item->id }})" aria-label="Mover pra trás" class="rounded-lg p-2 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-900 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                </button>
                            @endif
                            <button type="button" wire:click="deleteItem({{ $item->id }})" wire:confirm="Excluir esse item do portfólio?" aria-label="Excluir" class="rounded-lg p-2 text-neutral-400 hover:bg-red-50 hover:text-red-600 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($items->hasPages())
            <div class="mt-5">{{ $items->onEachSide(1)->links() }}</div>
        @endif
    @endif

    {{-- Modal: cadastro rápido de trabalho --}}
    <div x-show="modalOpen" x-cloak
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm bg-black/60"
         @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false">
        <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between px-5 py-4 border-b border-neutral-100">
                <h2 class="text-[15px] font-extrabold text-neutral-900">Novo no portfólio</h2>
                <button type="button" @click="modalOpen = false" class="p-1 -m-1 text-neutral-500 hover:text-neutral-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-5">
                <form wire:submit="addItem" class="space-y-3">
                    <div>
                        <input type="text" wire:model="newTitle" placeholder="Título (ex: Instalação split 12000 BTUs, ou Como funciona a locação)" autofocus
                               class="w-full rounded-xl bg-neutral-50 border border-neutral-200 focus:ring-2 focus:ring-emerald-400/30 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        @error('newTitle') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <p class="text-xs text-neutral-400">Fotos e texto você coloca na tela seguinte.</p>
                    <button type="submit" wire:loading.attr="disabled"
                            class="w-full rounded-xl bg-[#1f9e6b] text-white font-bold px-5 py-2.5 text-sm hover:bg-[#188a5e] transition disabled:opacity-50">
                        Criar e continuar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
