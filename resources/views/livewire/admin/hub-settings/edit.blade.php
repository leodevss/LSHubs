<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Hub Digital</h1>
        <p class="text-sm text-slate-500 mt-1">Ative, personalize e reordene os botões que aparecem na vitrine digital dos seus clientes.</p>
    </div>

    {{-- Step indicator: every step is directly clickable, since (unlike a
         signup wizard) this is a permanent settings screen the lojista
         revisits -- no need to walk through Identidade/Contato again just
         to tweak a button label. --}}
    <div class="flex items-center max-w-lg mb-8">
        @foreach ([1 => 'Identidade', 2 => 'Contato', 3 => 'Botões', 4 => 'Pronto'] as $n => $stepLabel)
            <button type="button" wire:click="goToStep({{ $n }})" class="flex items-center gap-2 group shrink-0">
                <span @class([
                    'flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold transition',
                    'bg-emerald-400 text-emerald-950' => $step > $n,
                    'bg-white text-slate-900' => $step === $n,
                    'ring-1 ring-white/15 text-slate-500 group-hover:bg-white/5' => $step < $n,
                ])>
                    @if ($step > $n)
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-3.5 w-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    @else
                        {{ $n }}
                    @endif
                </span>
                <span @class(['text-xs font-medium hidden sm:inline transition', 'text-white' => $step === $n, 'text-slate-500' => $step !== $n])>{{ $stepLabel }}</span>
            </button>
            @if ($n < 4)
                <span class="flex-1 h-px bg-white/10 mx-2"></span>
            @endif
        @endforeach
    </div>

    @php($hubUrl = \App\Support\TenantContext::current()->publicUrl('portal.hub'))

    {{-- Step 1: Identidade --}}
    @if ($step === 1)
        <div class="max-w-lg mb-4 rounded-2xl bg-emerald-500/[0.06] ring-1 ring-emerald-400/20 p-5">
            <h2 class="text-sm font-semibold text-emerald-300 mb-1.5">Como funciona</h2>
            <p class="text-sm text-slate-300 leading-relaxed">
                O Hub Digital é a página pública da sua loja — um link único, no estilo "linktree", que você compartilha no WhatsApp, Instagram ou cartão de visita.
                Vamos configurar em 4 passos rápidos: identidade, contato, botões e pronto.
            </p>
        </div>

        <form wire:submit="saveIdentity" class="space-y-4 max-w-lg">
            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-4">
                <div>
                    <span class="text-sm text-slate-400 block mb-1.5">Nome da loja</span>
                    <input type="text" wire:model="tenantName" placeholder="Nome que aparece na vitrine e no painel"
                           class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('tenantName') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4 pt-2 border-t border-white/5">
                    <label class="block">
                        <span class="text-sm text-slate-400 block mb-1.5">Cor de fundo</span>
                        <input type="color" wire:model="backgroundColor" class="w-full h-10 rounded-xl bg-black/20 ring-1 ring-white/10">
                    </label>
                    <label class="block">
                        <span class="text-sm text-slate-400 block mb-1.5">Cor dos botões</span>
                        <input type="color" wire:model="buttonColor" class="w-full h-10 rounded-xl bg-black/20 ring-1 ring-white/10">
                    </label>
                </div>
                @error('backgroundColor') <p class="text-sm text-red-400">{{ $message }}</p> @enderror
                @error('buttonColor') <p class="text-sm text-red-400">{{ $message }}</p> @enderror

                <div class="pt-2 border-t border-white/5">
                    <span class="text-sm text-slate-400 block mb-2">Foto de perfil / logo</span>
                    <div class="flex items-center gap-4">
                        @if ($logo)
                            <img src="{{ $logo->temporaryUrl() }}" class="h-16 w-16 rounded-full object-cover ring-1 ring-white/10">
                        @elseif ($currentLogoUrl)
                            <img src="{{ $currentLogoUrl }}" class="h-16 w-16 rounded-full object-cover ring-1 ring-white/10">
                        @else
                            <div class="h-16 w-16 rounded-full bg-black/30 ring-1 ring-white/10 flex items-center justify-center text-slate-500 text-xs">Sem foto</div>
                        @endif
                        <div>
                            <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp"
                                   class="text-sm text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-sm file:text-slate-200">
                            <p class="text-xs text-slate-600 mt-1">JPG, PNG ou WEBP, até 8MB.</p>
                            <div wire:loading wire:target="logo" class="text-xs text-slate-500 mt-1">Enviando...</div>
                        </div>
                    </div>
                    @error('logo') <p class="text-sm text-red-400 mt-2">{{ $message }}</p> @enderror
                </div>
            </div>

            <button type="submit" wire:loading.attr="disabled" wire:target="saveIdentity"
                    class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-white transition">
                <span wire:loading.remove wire:target="saveIdentity">Continuar</span>
                <span wire:loading wire:target="saveIdentity">Salvando...</span>
            </button>
        </form>
    @endif

    {{-- Step 2: Contato --}}
    @if ($step === 2)
        <form wire:submit="saveContact" class="space-y-4 max-w-lg">
            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-4">
                <div>
                    <span class="text-sm text-slate-400 block mb-1.5">Link do Google Maps</span>
                    <input type="text" wire:model="googleMapsUrl" placeholder="Cole aqui o link de compartilhar do Google Maps"
                           class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    <p class="text-xs text-slate-600 mt-1.5">No Google Maps: abra sua loja &rarr; Compartilhar &rarr; copiar link. Sem isso, o botão de Endereço fica escondido.</p>
                    @error('googleMapsUrl') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 border-t border-white/5">
                    <span class="text-sm text-slate-400 block mb-1.5">WhatsApp (usado no Orçamento Rápido)</span>
                    <input type="text" wire:model="whatsappNumber" placeholder="DDI+DDD+número, ex: 5511999999999"
                           class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    <p class="text-xs text-slate-600 mt-1.5">Sem isso, o botão de Orçamento Rápido fica escondido.</p>
                    @error('whatsappNumber') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" wire:click="goToStep(1)" class="rounded-xl ring-1 ring-white/15 px-5 py-2.5 text-sm hover:bg-white/5 transition">
                    ← Voltar
                </button>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveContact"
                        class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-white transition">
                    <span wire:loading.remove wire:target="saveContact">Continuar</span>
                    <span wire:loading wire:target="saveContact">Salvando...</span>
                </button>
            </div>
        </form>
    @endif

    {{-- Step 3: Botões --}}
    @if ($step === 3)
        <form wire:submit="saveLinks" class="space-y-4 max-w-lg">
            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-2 space-y-1">
                @foreach ($links as $index => $link)
                    <div class="rounded-xl px-3 py-3 space-y-2 {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                        <div class="flex items-center justify-between gap-3">
                            <label class="flex items-center gap-3 text-sm flex-1">
                                <input type="checkbox" wire:model="links.{{ $index }}.enabled" class="rounded">
                                @if ($link['type'] === 'custom')
                                    <input type="text" wire:model="links.{{ $index }}.label" placeholder="Nome do botão"
                                           class="flex-1 rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                                @else
                                    <span>{{ $builtInLabels[$link['type']] }}</span>
                                @endif
                            </label>
                            <div class="flex gap-1 shrink-0">
                                <button type="button" wire:click="moveUp({{ $index }})" @disabled($index === 0)
                                        class="rounded-lg ring-1 ring-white/10 px-2 py-1 text-xs disabled:opacity-30 hover:bg-white/5 transition">↑</button>
                                <button type="button" wire:click="moveDown({{ $index }})" @disabled($index === count($links) - 1)
                                        class="rounded-lg ring-1 ring-white/10 px-2 py-1 text-xs disabled:opacity-30 hover:bg-white/5 transition">↓</button>
                                @if ($link['type'] === 'custom')
                                    <button type="button" wire:click="deleteLink({{ $link['id'] }})"
                                            wire:confirm="Excluir este botão?"
                                            class="rounded-lg ring-1 ring-red-900/50 text-red-400 px-2 py-1 text-xs hover:bg-red-500/10 transition">✕</button>
                                @endif
                            </div>
                        </div>

                        @if ($link['type'] !== 'custom')
                            <p class="text-xs text-slate-500 pl-7">{{ $builtInDescriptions[$link['type']] ?? '' }}</p>

                            <div class="pl-7 grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                <div>
                                    <span class="text-[11px] text-slate-500 block mb-1">Título que o cliente vê</span>
                                    <input type="text" wire:model="links.{{ $index }}.label"
                                           class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                                </div>
                                <div>
                                    <span class="text-[11px] text-slate-500 block mb-1">Descrição que o cliente vê</span>
                                    <input type="text" wire:model="links.{{ $index }}.description"
                                           placeholder="{{ $link['type'] === 'client_area' ? 'Em branco = descrição automática' : '' }}"
                                           class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                                </div>
                            </div>
                        @endif

                        @if ($link['type'] === 'custom')
                            <div class="grid grid-cols-2 gap-2 pl-7">
                                <input type="url" wire:model="links.{{ $index }}.url" placeholder="https://..."
                                       class="rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                                <select wire:model="links.{{ $index }}.icon" class="rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                                    @foreach ($iconOptions as $value => $optionLabel)
                                        <option value="{{ $value }}">{{ $optionLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="pl-7">
                                <textarea wire:model="links.{{ $index }}.description" rows="2" placeholder="Descrição (opcional) — se preenchida, mostra um aviso antes de abrir o link"
                                          class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm resize-none"></textarea>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="flex items-center gap-3">
                <button type="button" wire:click="goToStep(2)" class="rounded-xl ring-1 ring-white/15 px-5 py-2.5 text-sm hover:bg-white/5 transition">
                    ← Voltar
                </button>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveLinks"
                        class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-white transition">
                    <span wire:loading.remove wire:target="saveLinks">Continuar</span>
                    <span wire:loading wire:target="saveLinks">Salvando...</span>
                </button>
            </div>
        </form>

        <div class="max-w-lg mt-6 rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-sm font-semibold mb-3">Adicionar botão personalizado</h2>

            <div class="space-y-3">
                <div>
                    <input type="text" wire:model="newLabel" placeholder="Nome do botão (ex: Nosso Instagram)"
                           class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('newLabel') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <input type="url" wire:model="newUrl" placeholder="https://..."
                           class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('newUrl') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <textarea wire:model="newDescription" rows="3" placeholder="Descrição (opcional) — se preenchida, mostra um aviso explicando antes de abrir o link"
                              class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"></textarea>
                    @error('newDescription') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <select wire:model="newIcon" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 px-3.5 py-2.5 text-sm">
                    @foreach ($iconOptions as $value => $optionLabel)
                        <option value="{{ $value }}">{{ $optionLabel }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="addLink" class="rounded-xl ring-1 ring-white/15 px-4 py-2.5 text-sm hover:bg-white/5 transition">
                    + Adicionar botão
                </button>
            </div>
        </div>
    @endif

    {{-- Step 4: Pronto --}}
    @if ($step === 4)
        <div class="max-w-lg space-y-4" x-data="{ copied: false }">
            <div class="rounded-2xl bg-emerald-500/[0.06] ring-1 ring-emerald-400/20 p-5 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full mb-3 bg-emerald-400/15 text-emerald-400">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </span>
                <h2 class="text-sm font-semibold text-emerald-300 mb-1.5">Seu Hub Digital está pronto</h2>
                <p class="text-sm text-slate-300 leading-relaxed">Compartilhe esse link no WhatsApp, Instagram ou cartão de visita.</p>
            </div>

            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
                <div class="flex items-center gap-2">
                    <input type="text" readonly value="{{ $hubUrl }}" onclick="this.select()"
                           class="flex-1 min-w-0 rounded-lg bg-black/20 ring-1 ring-white/10 px-3 py-2 text-sm text-slate-200 truncate">
                    <button type="button"
                            x-on:click="navigator.clipboard.writeText('{{ $hubUrl }}'); copied = true; setTimeout(() => copied = false, 1500)"
                            class="shrink-0 rounded-lg ring-1 ring-emerald-400/30 text-emerald-300 px-3 py-2 text-sm hover:bg-emerald-400/10 transition">
                        <span x-show="!copied">Copiar link</span>
                        <span x-show="copied" x-cloak>Copiado!</span>
                    </button>
                </div>
                <a href="{{ $hubUrl }}" target="_blank" rel="noopener"
                   class="mt-3 flex items-center justify-center gap-2 rounded-xl ring-1 ring-white/15 px-4 py-2.5 text-sm hover:bg-white/5 transition">
                    Ver meu Hub
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 3L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
            </div>

            <button type="button" wire:click="goToStep(3)" class="rounded-xl ring-1 ring-white/15 px-5 py-2.5 text-sm hover:bg-white/5 transition">
                ← Voltar e ajustar botões
            </button>
        </div>
    @endif
</div>
