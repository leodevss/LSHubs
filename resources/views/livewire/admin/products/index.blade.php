<div x-data="{
        modalOpen: false,
        view: 'grade',
        init() {
            try { this.view = localStorage.getItem('lshubs.products.view') || 'grade'; } catch (e) {}
            this.$watch('view', (v) => { try { localStorage.setItem('lshubs.products.view', v); } catch (e) {} });
        },
     }">

    {{-- Cabeçalho --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Produtos</h1>
            <p class="text-sm text-neutral-500 mt-1">{{ $totalCount }} {{ $totalCount === 1 ? 'produto' : 'produtos' }} no catálogo que o cliente vê pelo seu Hub.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.leo', ['q' => 'Quero cadastrar um produto']) }}" wire:navigate
               class="hidden sm:inline-flex items-center gap-2 rounded-xl bg-white ring-1 ring-neutral-200 pl-1.5 pr-3.5 py-1.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full">
                Cadastrar com o Léo
            </a>
            <button type="button" @click="modalOpen = true"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#1f9e6b] text-white font-bold px-4 py-2.5 text-sm shadow-sm shadow-emerald-900/10 hover:bg-[#188a5e] transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                Novo produto
            </button>
        </div>
    </div>

    {{-- Barra de ferramentas --}}
    <div class="sticky top-0 lg:top-2 z-20 -mx-1 px-1 py-2 mb-5 bg-[#f7f8fb]/90 backdrop-blur">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar produto..."
                       class="w-full rounded-xl bg-white ring-1 ring-neutral-200 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none pl-10 pr-3.5 py-2.5 text-[16px] sm:text-sm transition">
            </div>
            <div class="flex items-center gap-2">
                <select wire:model.live="sort" class="rounded-xl bg-white ring-1 ring-neutral-200 border-0 py-2.5 pl-3 pr-8 text-sm font-medium text-neutral-700 focus:ring-2 focus:ring-emerald-400/40">
                    <option value="ordem">Ordem do catálogo</option>
                    <option value="nome">Nome (A-Z)</option>
                    <option value="preco">Menor preço</option>
                    <option value="estoque">Menor estoque</option>
                </select>
                <div class="flex rounded-xl bg-white ring-1 ring-neutral-200 p-1">
                    <button type="button" @click="view = 'grade'" :class="view === 'grade' ? 'bg-neutral-900 text-white' : 'text-neutral-500 hover:text-neutral-900'" class="rounded-lg p-1.5 transition" aria-label="Ver em grade">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>
                    </button>
                    <button type="button" @click="view = 'lista'" :class="view === 'lista' ? 'bg-neutral-900 text-white' : 'text-neutral-500 hover:text-neutral-900'" class="rounded-lg p-1.5 transition" aria-label="Ver em lista">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" /></svg>
                    </button>
                </div>
            </div>
        </div>
        <div class="mt-3 flex gap-2 overflow-x-auto" style="scrollbar-width: none;">
            @foreach (['todos' => 'Todos', 'ativos' => 'Ativos', 'inativos' => 'Inativos', 'esgotados' => 'Esgotados'] as $key => $label)
                <button type="button" wire:click="$set('status', '{{ $key }}')"
                        @class(['shrink-0 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[13px] font-semibold transition',
                                'bg-neutral-900 text-white' => $status === $key,
                                'bg-white ring-1 ring-neutral-200 text-neutral-600 hover:text-neutral-900' => $status !== $key])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-[11px]', 'bg-white/20' => $status === $key, 'bg-neutral-100 text-neutral-500' => $status !== $key])>{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div wire:loading.class="opacity-60" wire:target="search,status,sort" class="transition-opacity">
        @if ($products->isEmpty())
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-16 px-6">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-7 w-7"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" /></svg>
                </span>
                @if ($search !== '' || $status !== 'todos')
                    <p class="text-sm font-bold text-neutral-800">Nada encontrado com esses filtros</p>
                    <button type="button" wire:click="$set('search', ''); $set('status', 'todos')" class="mt-2 text-sm font-semibold text-emerald-700 hover:underline">Limpar filtros</button>
                @else
                    <p class="text-base font-bold text-neutral-800">Seu catálogo ainda está vazio</p>
                    <p class="text-sm text-neutral-500 mt-1">Cadastre o primeiro produto — ou peça pro Léo fazer isso por você.</p>
                    <button type="button" @click="modalOpen = true" class="mt-5 rounded-xl bg-[#1f9e6b] text-white px-5 py-2.5 text-sm font-bold">Cadastrar produto</button>
                @endif
            </div>
        @else
            {{-- Grade --}}
            <div x-show="view === 'grade'" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
                @foreach ($products as $product)
                    <div wire:key="grid-{{ $product->id }}" class="group relative rounded-3xl bg-white ring-1 ring-neutral-200/70 overflow-hidden shadow-[0_8px_24px_-16px_rgba(15,23,42,0.25)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_20px_40px_-20px_rgba(15,23,42,0.35)]">
                        <a href="{{ route('admin.products.edit', $product) }}" wire:navigate class="block">
                            <div class="relative aspect-square bg-neutral-100 overflow-hidden">
                                @if ($product->photoUrl())
                                    <img src="{{ $product->photoThumbUrl() }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105 {{ $product->active ? '' : 'grayscale opacity-60' }}">
                                @else
                                    <div class="h-full w-full flex items-center justify-center text-4xl font-extrabold text-emerald-700/40" style="background: linear-gradient(135deg, #ecfdf5, #f0f9ff);">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</div>
                                @endif
                                <div class="absolute left-2.5 top-2.5 flex flex-wrap gap-1.5">
                                    @unless ($product->active)<span class="rounded-full bg-neutral-900/80 px-2 py-0.5 text-[10.5px] font-bold text-white backdrop-blur">Oculto</span>@endunless
                                    @if ($product->stock_quantity !== null && $product->stock_quantity <= 0)<span class="rounded-full bg-red-600 px-2 py-0.5 text-[10.5px] font-bold text-white">Esgotado</span>@endif
                                </div>
                            </div>
                            <div class="p-3.5 pb-2">
                                <div class="text-[14px] font-bold text-neutral-900 leading-snug line-clamp-2 min-h-[2.5em]">{{ $product->name }}</div>
                                <div class="mt-1.5 flex items-center justify-between gap-2">
                                    <span class="text-[15px] font-extrabold text-neutral-900">{{ $product->hide_price ? 'Sob consulta' : 'R$ '.number_format($product->price, 2, ',', '.') }}</span>
                                    @if ($product->stock_quantity > 0)<span class="text-[11.5px] font-semibold text-neutral-500">{{ $product->stock_quantity }} un.</span>@endif
                                </div>
                            </div>
                        </a>
                        <div class="flex items-center justify-between px-3.5 pb-3 pt-1">
                            <button type="button" wire:click="toggleActive({{ $product->id }})" class="flex items-center gap-2 text-[12px] font-semibold text-neutral-500" aria-label="Mostrar ou esconder no catálogo">
                                <span @class(['relative inline-flex h-5 w-9 rounded-full transition', 'bg-emerald-500' => $product->active, 'bg-neutral-300' => ! $product->active])>
                                    <span @class(['absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all', 'left-[1.125rem]' => $product->active, 'left-0.5' => ! $product->active])></span>
                                </span>
                                {{ $product->active ? 'No catálogo' : 'Oculto' }}
                            </button>
                            <div class="relative" x-data="{ menu: false }" @click.outside="menu = false">
                                <button type="button" @click="menu = !menu" class="rounded-lg p-1.5 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-900 transition" aria-label="Mais ações">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><circle cx="5" cy="12" r="1.8" /><circle cx="12" cy="12" r="1.8" /><circle cx="19" cy="12" r="1.8" /></svg>
                                </button>
                                <div x-show="menu" x-cloak x-transition class="absolute right-0 bottom-9 z-10 w-40 rounded-xl bg-white ring-1 ring-neutral-200 shadow-xl py-1 text-sm">
                                    <a href="{{ route('admin.products.edit', $product) }}" wire:navigate class="block px-3.5 py-2 font-medium text-neutral-700 hover:bg-neutral-50">Editar</a>
                                    <button type="button" wire:click="deleteProduct({{ $product->id }})" wire:confirm="Excluir esse produto?" class="w-full text-left px-3.5 py-2 font-medium text-red-600 hover:bg-red-50">Excluir</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Lista --}}
            <div x-show="view === 'lista'" x-cloak class="rounded-3xl bg-white ring-1 ring-neutral-200/70 overflow-hidden divide-y divide-neutral-100">
                @foreach ($products as $product)
                    <div wire:key="list-{{ $product->id }}" class="flex items-center gap-3.5 px-4 py-3 hover:bg-neutral-50/70 transition">
                        @if ($product->photoUrl())
                            <img src="{{ $product->photoThumbUrl() }}" alt="" loading="lazy" class="h-12 w-12 rounded-xl object-cover shrink-0 {{ $product->active ? '' : 'grayscale opacity-60' }}">
                        @else
                            <div class="h-12 w-12 rounded-xl flex items-center justify-center text-lg font-extrabold text-emerald-700/50 shrink-0" style="background: linear-gradient(135deg, #ecfdf5, #f0f9ff);">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</div>
                        @endif
                        <a href="{{ route('admin.products.edit', $product) }}" wire:navigate class="min-w-0 flex-1">
                            <div class="text-sm font-bold text-neutral-900 truncate">{{ $product->name }}</div>
                            <div class="text-xs text-neutral-500 mt-0.5">
                                {{ $product->hide_price ? 'Sob consulta' : 'R$ '.number_format($product->price, 2, ',', '.') }} ·
                                <span class="{{ $product->stock_quantity > 0 ? '' : 'text-red-600 font-semibold' }}">{{ $product->stock_quantity > 0 ? $product->stock_quantity.' em estoque' : 'Esgotado' }}</span>
                            </div>
                        </a>
                        <button type="button" wire:click="toggleActive({{ $product->id }})" aria-label="Mostrar ou esconder no catálogo"
                                @class(['relative inline-flex h-5 w-9 shrink-0 rounded-full transition', 'bg-emerald-500' => $product->active, 'bg-neutral-300' => ! $product->active])>
                            <span @class(['absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all', 'left-[1.125rem]' => $product->active, 'left-0.5' => ! $product->active])></span>
                        </button>
                        @if ($sort === 'ordem' && $search === '' && $status === 'todos')
                            <div class="hidden sm:flex gap-1 shrink-0">
                                <button type="button" wire:click="moveUp({{ $product->id }})" aria-label="Subir" class="rounded-lg p-1.5 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-900"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" /></svg></button>
                                <button type="button" wire:click="moveDown({{ $product->id }})" aria-label="Descer" class="rounded-lg p-1.5 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-900"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg></button>
                            </div>
                        @endif
                        <button type="button" wire:click="deleteProduct({{ $product->id }})" wire:confirm="Excluir esse produto?" aria-label="Excluir" class="shrink-0 rounded-lg p-1.5 text-neutral-400 hover:bg-red-50 hover:text-red-600 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                        </button>
                    </div>
                @endforeach
            </div>

            {{-- Carrega mais sozinho ao chegar no fim --}}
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

    {{-- Modal: cadastro rápido de produto --}}
    <div x-show="modalOpen" x-cloak
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm bg-black/60"
         @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false">
        <div class="w-full max-w-md rounded-2xl bg-white border border-neutral-200/70 shadow-2xl">
            <div class="flex items-center justify-between px-5 py-4 border-b border-neutral-100">
                <h2 class="text-sm font-semibold text-neutral-900">Novo produto</h2>
                <button type="button" @click="modalOpen = false" class="p-1 -m-1 text-neutral-500 hover:text-neutral-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-5">
                <form wire:submit="addProduct" class="space-y-3">
                    <div>
                        <input type="text" wire:model="newName" placeholder="Nome (ex: Óleo de argan 100ml)" autofocus
                               class="w-full rounded-xl bg-neutral-50 border border-neutral-200 focus:ring-2 focus:ring-emerald-400/30 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        @error('newName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <input type="number" wire:model="newPrice" min="0" step="0.01" placeholder="Preço"
                                   class="w-full rounded-xl bg-neutral-50 border border-neutral-200 focus:ring-2 focus:ring-emerald-400/30 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('newPrice') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="number" wire:model="newStock" min="0" step="1" placeholder="Estoque"
                                   class="w-full rounded-xl bg-neutral-50 border border-neutral-200 focus:ring-2 focus:ring-emerald-400/30 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('newStock') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="text-xs text-neutral-400">Você adiciona fotos e descrição na tela seguinte.</p>
                    <button type="submit" wire:loading.attr="disabled"
                            class="w-full rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm hover:bg-[#188a5e] transition disabled:opacity-50">
                        Criar produto
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
