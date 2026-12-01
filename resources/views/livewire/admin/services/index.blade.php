<div x-data="{ dirty: false, modalOpen: false }" x-on:saved.window="dirty = false" x-on:service-added.window="modalOpen = false">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Serviços</h1>
            <p class="text-sm text-neutral-500 mt-1">O que o cliente escolhe antes de marcar um horário no seu Hub.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.leo', ['q' => 'Quero cadastrar um serviço']) }}" wire:navigate
               class="hidden sm:inline-flex items-center gap-2 rounded-xl bg-white ring-1 ring-neutral-200 pl-1.5 pr-3.5 py-1.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full">
                Cadastrar com o Léo
            </a>
            <button type="button" @click="modalOpen = true"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#1f9e6b] text-white font-bold px-4 py-2.5 text-sm shadow-sm shadow-emerald-900/10 hover:bg-[#188a5e] transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                Novo serviço
            </button>
        </div>
    </div>

    <form wire:submit="save" x-on:input="dirty = true" x-on:change="dirty = true">
        @if (empty($services))
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-16 px-6">
                <p class="text-base font-bold text-neutral-800">Nenhum serviço cadastrado ainda</p>
                <p class="text-sm text-neutral-500 mt-1">Ex.: corte, limpeza de ar-condicionado, consulta.</p>
                <button type="button" @click="modalOpen = true" class="mt-5 rounded-xl bg-[#1f9e6b] text-white px-5 py-2.5 text-sm font-bold">Cadastrar serviço</button>
            </div>
        @else
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($services as $index => $service)
                    <div wire:key="s-{{ $service['id'] }}" class="rounded-3xl bg-white ring-1 ring-neutral-200/70 p-4 sm:p-5 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)] transition {{ $service['active'] ? '' : 'opacity-70' }}">
                        <div class="flex items-start gap-3">
                            <input type="text" wire:model="services.{{ $index }}.name" placeholder="Nome do serviço" aria-label="Nome do serviço"
                                   class="min-w-0 flex-1 rounded-xl border-0 bg-transparent px-0 py-1 text-[16px] font-bold text-neutral-900 focus:ring-0 focus:bg-neutral-50 focus:px-2 transition-all">
                            <label class="flex shrink-0 cursor-pointer items-center gap-2 pt-1.5" title="Mostrar no Hub">
                                <input type="checkbox" wire:model="services.{{ $index }}.active" class="peer sr-only">
                                <span class="relative inline-flex h-5 w-9 rounded-full bg-neutral-300 transition peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-[1.125rem]"></span>
                            </label>
                        </div>
                        <input type="text" wire:model="services.{{ $index }}.description" placeholder="Descrição breve (o cliente vê ao escolher)" aria-label="Descrição"
                               class="mt-1 w-full rounded-xl border-0 bg-neutral-50 px-3 py-2 text-[13px] text-neutral-600 focus:ring-2 focus:ring-emerald-400/40">
                        <div class="mt-3 flex items-center gap-2">
                            <label class="flex items-center gap-1.5 rounded-xl bg-neutral-50 px-3 py-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                <input type="number" wire:model="services.{{ $index }}.duration_minutes" min="5" step="5" aria-label="Duração em minutos"
                                       class="w-12 border-0 bg-transparent p-0 text-sm font-bold text-neutral-800 focus:ring-0">
                                <span class="text-xs font-semibold text-neutral-400">min</span>
                            </label>
                            <label class="flex items-center gap-1.5 rounded-xl bg-neutral-50 px-3 py-2">
                                <span class="text-xs font-semibold text-neutral-400">R$</span>
                                <input type="number" wire:model="services.{{ $index }}.price" min="0" step="0.01" placeholder="—" aria-label="Preço"
                                       class="w-20 border-0 bg-transparent p-0 text-sm font-bold text-neutral-800 focus:ring-0">
                            </label>
                            <button type="button" wire:click="deleteService({{ $service['id'] }})" wire:confirm="Excluir esse serviço?" aria-label="Excluir serviço"
                                    class="ml-auto rounded-lg p-2 text-neutral-400 hover:bg-red-50 hover:text-red-600 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Barra de salvar: só aparece quando algo mudou --}}
        <div x-show="dirty" x-cloak x-transition.opacity class="sticky bottom-24 lg:bottom-4 z-20 mt-5 flex items-center justify-between gap-3 rounded-2xl bg-neutral-900 px-4 py-3 text-white shadow-2xl">
            <span class="text-sm font-semibold">Você tem alterações não salvas</span>
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-xl bg-emerald-400 px-4 py-2 text-sm font-bold text-emerald-950 hover:bg-emerald-300 transition disabled:opacity-50">
                <span wire:loading.remove wire:target="save">Salvar alterações</span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
        </div>
    </form>
    <div x-data="{ shown: false }" x-on:saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak x-transition
         class="fixed bottom-24 lg:bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-full bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-xl">Salvo!</div>

    {{-- Novo serviço --}}
    <div x-show="modalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm bg-black/60"
         @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false">
        <form wire:submit="addService" class="w-full max-w-md rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-neutral-100 px-5 py-4">
                <h2 class="text-[15px] font-extrabold text-neutral-900">Novo serviço</h2>
                <button type="button" @click="modalOpen = false" class="text-neutral-400 hover:text-neutral-900" aria-label="Fechar">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div class="space-y-3 p-5">
                <div>
                    <input type="text" wire:model="newName" placeholder="Nome (ex: Limpeza de split)"
                           class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 focus:ring-2 focus:ring-emerald-400/40 px-3.5 py-2.5 text-[16px] sm:text-sm">
                    @error('newName') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <input type="text" wire:model="newDescription" placeholder="Descrição breve (opcional)"
                           class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 focus:ring-2 focus:ring-emerald-400/40 px-3.5 py-2.5 text-[16px] sm:text-sm">
                    @error('newDescription') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <input type="number" wire:model="newDuration" min="5" step="5" placeholder="Duração (min)"
                               class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 focus:ring-2 focus:ring-emerald-400/40 px-3.5 py-2.5 text-[16px] sm:text-sm">
                        @error('newDuration') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input type="number" wire:model="newPrice" min="0" step="0.01" placeholder="Preço (opcional)"
                               class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 focus:ring-2 focus:ring-emerald-400/40 px-3.5 py-2.5 text-[16px] sm:text-sm">
                        @error('newPrice') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-[#1f9e6b] py-2.5 text-sm font-bold text-white hover:bg-[#188a5e] transition disabled:opacity-50">Cadastrar serviço</button>
            </div>
        </form>
    </div>
</div>
