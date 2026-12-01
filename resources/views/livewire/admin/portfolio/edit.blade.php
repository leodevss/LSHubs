@php
    $input = 'w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 focus:bg-white focus:ring-2 focus:ring-emerald-400/40 px-3.5 py-2.5 text-[16px] sm:text-sm transition';
    $card = 'rounded-3xl bg-white ring-1 ring-neutral-200/70 p-5 sm:p-6 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]';
    $publicUrl = \App\Support\TenantContext::current()->publicUrl('portal.portfolio.index').'?ver='.$item->id;
@endphp
<div x-data="{ toast: false }" x-on:saved.window="toast = true; setTimeout(() => toast = false, 2200)">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.portfolio.index') }}" wire:navigate aria-label="Voltar"
           class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white ring-1 ring-neutral-200 text-neutral-600 hover:text-neutral-900 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
        </a>
        <div class="min-w-0 flex-1">
            <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-neutral-400">Portfólio</p>
            <h1 class="truncate text-[22px] font-extrabold tracking-tight text-neutral-900">{{ $item->title }}</h1>
        </div>
        <a href="{{ $publicUrl }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-1.5 rounded-xl bg-white ring-1 ring-neutral-200 px-3.5 py-2.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition">
            <span class="hidden sm:inline">Ver como o cliente vê</span><span class="sm:hidden">Ver</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 3L21 3m0 0h-5.25M21 3v5.25" /></svg>
        </a>
    </div>

    <form wire:submit="save" class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-5 min-w-0">
            <section class="{{ $card }}">
                <label class="block text-[13px] font-bold text-neutral-800 mb-1.5">Título</label>
                <input type="text" wire:model="title" class="{{ $input }} !text-[16px] font-semibold">
                @error('title') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror

                <label class="mt-5 block text-[13px] font-bold text-neutral-800 mb-1.5">Texto</label>
                <textarea wire:model="description" rows="16"
                          placeholder="Uma legenda curta pra um trabalho, ou um guia completo (como funciona, tabela de preços, dúvidas)."
                          class="{{ $input }} leading-relaxed"></textarea>
                @error('description') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
            </section>
        </div>

        <div class="space-y-5">
            <section class="{{ $card }}">
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-extrabold text-neutral-900">Fotos</h2>
                    <span class="text-xs text-neutral-400">até 3 · a 1ª é a capa</span>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-2.5">
                    @foreach ([0, 1, 2] as $slot)
                        @php($src = $photos[$slot] ? $photos[$slot]->temporaryUrl() : ($currentPhotoUrls[$slot] ?? null))
                        <div class="relative">
                            <label class="group relative flex aspect-square cursor-pointer items-center justify-center overflow-hidden rounded-2xl {{ $src ? 'ring-1 ring-neutral-200' : 'border-2 border-dashed border-neutral-200 bg-neutral-50 hover:border-emerald-300 hover:bg-emerald-50/40' }} transition">
                                @if ($src)
                                    <img src="{{ $src }}" alt="" class="h-full w-full object-cover">
                                    <span class="absolute inset-0 flex items-center justify-center bg-black/40 text-[11px] font-bold text-white opacity-0 transition group-hover:opacity-100">Trocar</span>
                                @else
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                @endif
                                @if ($slot === 0 && $src)
                                    <span class="absolute left-1.5 top-1.5 rounded-full bg-white/90 px-1.5 py-0.5 text-[10px] font-bold text-neutral-700">Capa</span>
                                @endif
                                <input type="file" wire:model="photos.{{ $slot }}" accept="image/png,image/jpeg,image/webp" class="sr-only">
                            </label>
                            @if (! $photos[$slot] && ($currentPhotoUrls[$slot] ?? null))
                                <button type="button" wire:click="removePhoto({{ $slot }})" wire:confirm="Remover essa foto?" aria-label="Remover foto"
                                        class="absolute -right-1.5 -top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-neutral-900 text-white ring-2 ring-white hover:bg-red-600 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-3 w-3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                </button>
                            @endif
                            <p wire:loading wire:target="photos.{{ $slot }}" class="mt-1 text-[11px] font-semibold text-emerald-600">Enviando...</p>
                            @error("photos.{$slot}") <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-neutral-400">Opcional. Pode ser foto do trabalho ou uma arte com texto: a página mostra a imagem inteira, sem cortar.</p>
            </section>

            <section class="{{ $card }}">
                <label class="flex cursor-pointer items-center justify-between gap-3">
                    <span>
                        <span class="block text-[15px] font-extrabold text-neutral-900">Publicado</span>
                        <span class="block text-xs text-neutral-500">Desligue pra esconder sem apagar.</span>
                    </span>
                    <input type="checkbox" wire:model="active" class="peer sr-only">
                    <span class="relative inline-flex h-6 w-11 shrink-0 rounded-full bg-neutral-300 transition peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-[1.375rem]"></span>
                </label>
            </section>

            <section class="rounded-3xl bg-neutral-900 p-5 text-white">
                <h2 class="text-[15px] font-extrabold">Como o texto vira página</h2>
                <div class="mt-4 space-y-3 text-[12.5px]">
                    <div>
                        <code class="block rounded-lg bg-white/10 px-2.5 py-1.5 font-mono text-[11.5px] text-emerald-200">Taxa de adesão:</code>
                        <p class="mt-1 text-white/60">Linha terminando em <b class="text-white">:</b> vira um título de seção.</p>
                    </div>
                    <div>
                        <code class="block rounded-lg bg-white/10 px-2.5 py-1.5 font-mono text-[11.5px] text-emerald-200">• Revisão inclusa</code>
                        <p class="mt-1 text-white/60">Começando com <b class="text-white">•</b> ou <b class="text-white">-</b> vira item com ✓.</p>
                    </div>
                    <div>
                        <code class="block rounded-lg bg-white/10 px-2.5 py-1.5 font-mono text-[11.5px] text-emerald-200">• 9.000 BTUs: R$ 149,90</code>
                        <p class="mt-1 text-white/60">Item com <b class="text-white">nome: valor</b> vira tabela, com o valor em destaque à direita.</p>
                    </div>
                    <p class="text-white/60">Texto longo aparece como <b class="text-white">guia</b>, com tempo de leitura. Texto curto com foto aparece como <b class="text-white">galeria</b>.</p>
                </div>
            </section>

            <button type="button" wire:click="deleteItem" wire:confirm="Excluir este item do portfólio? Isso não pode ser desfeito."
                    class="w-full rounded-2xl py-2.5 text-[13px] font-bold text-red-600 ring-1 ring-red-200 hover:bg-red-50 transition">
                Excluir do portfólio
            </button>
        </div>

        <div class="sticky bottom-24 lg:bottom-4 z-20 flex justify-end lg:col-span-2">
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="rounded-2xl bg-[#1f9e6b] px-6 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-900/20 hover:bg-[#188a5e] transition disabled:opacity-60">
                <span wire:loading.remove wire:target="save">Salvar alterações</span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
        </div>
    </form>

    <div x-show="toast" x-cloak x-transition
         class="fixed bottom-24 lg:bottom-6 left-1/2 z-[60] -translate-x-1/2 inline-flex items-center gap-2 rounded-full bg-neutral-900 px-4 py-2.5 text-sm font-bold text-white shadow-xl">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4 text-emerald-400"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
        Salvo!
    </div>
</div>
