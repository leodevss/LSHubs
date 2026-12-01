@php
    $hubUrl = \App\Support\TenantContext::current()->publicUrl('portal.hub');
    $input = 'w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 focus:bg-white focus:ring-2 focus:ring-emerald-400/40 px-3.5 py-2.5 text-[16px] sm:text-sm transition';
    $label = 'block text-[13px] font-bold text-neutral-800 mb-1.5';
    $hint = 'text-xs text-neutral-400 mt-1.5';
    $card = 'rounded-3xl bg-white ring-1 ring-neutral-200/70 p-5 sm:p-6 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]';
    $palettes = [
        ['Grafite', '#0f0f10', '#d4af37'],
        ['Marfim', '#faf7f2', '#1f2937'],
        ['Esmeralda', '#0b2b22', '#34d399'],
        ['Oceano', '#0b1f33', '#38bdf8'],
        ['Rosé', '#fff5f5', '#be185d'],
        ['Areia', '#f4efe6', '#9a6b3f'],
    ];
    $luxIcons = ['client_area' => 'user', 'scheduling' => 'calendar', 'catalog' => 'bag'];
    $pillTypes = ['address', 'quick_quote'];
    $typeHints = [
        'scheduling' => 'Agenda online',
        'catalog' => 'Produtos e pedidos',
        'client_area' => 'Faturas, contrato e histórico do cliente',
        'portfolio' => 'Galeria de trabalhos',
        'address' => 'Mapa e rota até a empresa',
        'quick_quote' => 'Pedido de orçamento no WhatsApp',
    ];
    $tabs = [
        'marca' => 'Marca',
        'capa' => 'Capa e história',
        'contato' => 'Contato',
        'atalhos' => 'Atalhos',
    ];
@endphp
<div x-data="{ tab: 'marca', preview: false, copied: false, adding: false, leoField: null, leoName: '', leoAsk: false, leoText: '' }"
     x-on:link-added.window="adding = false"
     x-on:focusin="if ($event.target.dataset.leo) { leoField = $event.target.dataset.leo; leoName = $event.target.dataset.leoName; }"
     x-init="$watch('tab', () => { leoField = null; leoAsk = false })"
     x-on:leo-wrote.window="leoAsk = false; leoText = ''; $nextTick(() => { const el = document.querySelector('[data-leo=' + CSS.escape($event.detail.field) + ']'); if (el) { el.classList.add('leo-flash'); setTimeout(() => el.classList.remove('leo-flash'), 1200); } })">
    <style>
        .leo-flash { animation: leo-flash 1.2s ease-out; }
        @keyframes leo-flash { 0% { box-shadow: 0 0 0 3px rgba(16,185,129,.55); background-color: #ecfdf5; } 100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); } }
        [data-leo]:focus { box-shadow: 0 0 0 2px rgba(16,185,129,.45); }
    </style>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800;900&display=swap">

    {{-- Cabeçalho --}}
    @include('livewire.admin.settings._tabs')

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Hub Digital</h1>
            <p class="text-sm text-neutral-500 mt-1">A página da sua empresa: o link que você coloca no Instagram, no WhatsApp e no cartão.</p>
        </div>
        <div class="flex w-full sm:w-auto items-center gap-2">
            <div class="flex min-w-0 flex-1 sm:flex-none items-center gap-1 rounded-xl bg-white ring-1 ring-neutral-200 pl-3.5 pr-1 py-1">
                <span class="min-w-0 truncate text-[13px] font-semibold text-neutral-600 sm:max-w-[16rem]">{{ preg_replace('#^https?://#', '', $hubUrl) }}</span>
                <button type="button" @click="navigator.clipboard.writeText(@js($hubUrl)); copied = true; setTimeout(() => copied = false, 1500)"
                        class="shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-50 transition">
                    <span x-show="!copied">Copiar</span><span x-show="copied" x-cloak>Copiado!</span>
                </button>
            </div>
            <button type="button" @click="preview = true" aria-label="Ver prévia"
                    class="lg:hidden inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-white px-3 py-2.5 text-sm font-bold text-neutral-800 ring-1 ring-neutral-200">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                Prévia
            </button>
            <a href="{{ $hubUrl }}" target="_blank" rel="noopener"
               class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-neutral-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-neutral-700 transition">
                Abrir
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 3L21 3m0 0h-5.25M21 3v5.25" /></svg>
            </a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px] xl:gap-10">
        <div class="min-w-0">
            {{-- Léo no Hub --}}
            <label class="mb-5 flex cursor-pointer items-center gap-4 rounded-3xl p-4 sm:p-5 ring-1 transition {{ $hubAssistantEnabled ? 'bg-gradient-to-br from-emerald-50 to-white ring-emerald-200' : 'bg-white ring-neutral-200/70' }}">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-12 w-12 shrink-0 rounded-full shadow-sm">
                <span class="min-w-0 flex-1">
                    <span class="block text-[15px] font-extrabold text-neutral-900">Léo atendendo no seu Hub</span>
                    <span class="mt-0.5 block text-[13px] leading-snug text-neutral-500">
                        @if ($hubAssistantEnabled)
                            Ligado: seu Hub tem capa, história e o Léo respondendo clientes 24h. Dados de cobrança só depois de confirmar CPF e telefone.
                        @else
                            Desligado: seu Hub está no visual antigo, só com botões. Ligue pra ganhar capa, história e o Léo atendendo.
                        @endif
                    </span>
                </span>
                <input type="checkbox" wire:model.live="hubAssistantEnabled" class="peer sr-only">
                <span class="relative inline-flex h-7 w-12 shrink-0 rounded-full bg-neutral-300 transition peer-checked:bg-emerald-500 after:absolute after:left-1 after:top-1 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-6"></span>
            </label>

            {{-- Abas --}}
            <div class="sticky top-0 z-10 -mx-4 mb-5 bg-[#f7f8fb]/90 px-4 py-2 backdrop-blur sm:mx-0 sm:px-0">
                <div class="flex gap-1 overflow-x-auto rounded-2xl bg-white p-1 ring-1 ring-neutral-200/70" style="scrollbar-width: none;">
                    @foreach ($tabs as $key => $tabLabel)
                        <button type="button" @click="tab = '{{ $key }}'"
                                class="shrink-0 flex-1 whitespace-nowrap rounded-xl px-3.5 py-2 text-[13px] font-bold transition"
                                :class="tab === '{{ $key }}' ? 'bg-neutral-900 text-white shadow-sm' : 'text-neutral-500 hover:text-neutral-900'">{{ $tabLabel }}</button>
                    @endforeach
                </div>
            </div>

            {{-- Marca --}}
            <form x-show="tab === 'marca'" wire:submit="saveIdentity" class="space-y-5">
                <section class="{{ $card }}">
                    <h2 class="text-[15px] font-extrabold text-neutral-900">Identidade</h2>
                    <p class="text-[13px] text-neutral-500 mt-0.5 mb-5">Como sua empresa se apresenta no topo do Hub.</p>

                    <div class="flex items-center gap-4 mb-5">
                        <label class="group relative shrink-0 cursor-pointer">
                            @if ($logo)
                                <img src="{{ $logo->temporaryUrl() }}" alt="" class="h-20 w-20 rounded-full object-cover ring-1 ring-neutral-200">
                            @elseif ($currentLogoUrl)
                                <img src="{{ $currentLogoUrl }}" alt="" class="h-20 w-20 rounded-full object-cover ring-1 ring-neutral-200">
                            @else
                                <span class="flex h-20 w-20 items-center justify-center rounded-full bg-neutral-50 text-2xl font-black text-neutral-300 ring-1 ring-dashed ring-neutral-300">{{ mb_substr($tenantName, 0, 1) }}</span>
                            @endif
                            <span class="absolute -bottom-0.5 -right-0.5 flex h-7 w-7 items-center justify-center rounded-full bg-neutral-900 text-white ring-2 ring-white transition group-hover:scale-110">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" /></svg>
                            </span>
                            <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="sr-only">
                        </label>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-neutral-800">Logo ou foto de perfil</p>
                            <p class="text-xs text-neutral-400 mt-0.5">Quadrada, JPG, PNG ou WEBP, até 8MB.</p>
                            <p wire:loading wire:target="logo" class="text-xs font-semibold text-emerald-600 mt-1">Enviando...</p>
                            @error('logo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="{{ $label }}">Nome da empresa</label>
                            <input type="text" wire:model.live.debounce.400ms="tenantName" class="{{ $input }}">
                            @error('tenantName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}">Instagram</label>
                            <div class="flex items-center rounded-xl bg-neutral-50 ring-1 ring-neutral-200 focus-within:bg-white focus-within:ring-2 focus-within:ring-emerald-400/40 transition">
                                <span class="pl-3.5 text-sm font-bold text-neutral-400">@</span>
                                <input type="text" wire:model.live.debounce.400ms="instagramHandle" placeholder="suaempresa"
                                       class="min-w-0 flex-1 border-0 bg-transparent px-1.5 py-2.5 text-[16px] sm:text-sm focus:ring-0">
                            </div>
                            @error('instagramHandle') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @if ($instagramHandle)
                        <div class="mt-3 space-y-2 rounded-2xl bg-neutral-50 p-3.5">
                            <label class="flex items-center gap-2.5 text-[13px] text-neutral-600">
                                <input type="checkbox" wire:model.live="instagramAsPrimaryName" class="rounded border-neutral-300 text-emerald-600 focus:ring-emerald-500">
                                Mostrar o @ como nome principal
                            </label>
                            @if ($instagramAsPrimaryName)
                                <label class="flex items-center gap-2.5 pl-6 text-[13px] text-neutral-600">
                                    <input type="checkbox" wire:model.live="instagramHideStoreName" class="rounded border-neutral-300 text-emerald-600 focus:ring-emerald-500">
                                    Esconder o nome da empresa (só o @)
                                </label>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4">
                        <label class="{{ $label }}">Frase de destaque</label>
                        <input type="text" data-leo="hubTagline" data-leo-name="Frase de destaque" wire:model.live.debounce.400ms="hubTagline" maxlength="255" placeholder="Ex.: Conforto térmico com quem entende" class="{{ $input }}">
                        <p class="{{ $hint }}">Aparece em letras pequenas ao lado do logo.</p>
                        @error('hubTagline') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </section>

                <section class="{{ $card }}">
                    <h2 class="text-[15px] font-extrabold text-neutral-900">Cores</h2>
                    <p class="text-[13px] text-neutral-500 mt-0.5 mb-4">Escolha uma combinação pronta ou ajuste as suas.</p>

                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5">
                        @foreach ($palettes as [$paletteName, $paletteBg, $paletteBtn])
                            @php($active = strtolower($backgroundColor) === $paletteBg && strtolower($buttonColor) === $paletteBtn)
                            <button type="button" @click="$wire.set('backgroundColor', '{{ $paletteBg }}'); $wire.set('buttonColor', '{{ $paletteBtn }}')"
                                    class="group flex flex-col items-center gap-1.5">
                                <span @class(['relative flex h-14 w-full items-end justify-end overflow-hidden rounded-2xl p-1.5 ring-1 transition group-hover:-translate-y-0.5', 'ring-2 ring-emerald-500 ring-offset-2' => $active, 'ring-neutral-200' => ! $active])
                                      style="background-color: {{ $paletteBg }};">
                                    <span class="h-5 w-5 rounded-full" style="background-color: {{ $paletteBtn }};"></span>
                                </span>
                                <span class="text-[11.5px] font-semibold text-neutral-500">{{ $paletteName }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 rounded-2xl bg-neutral-50 p-2.5 ring-1 ring-neutral-200 cursor-pointer">
                            <input type="color" wire:model.live.debounce.150ms="backgroundColor" class="h-10 w-10 shrink-0 cursor-pointer rounded-xl border-0 bg-transparent p-0">
                            <span class="min-w-0">
                                <span class="block text-[12.5px] font-bold text-neutral-800">Fundo</span>
                                <span class="block text-[11.5px] uppercase text-neutral-400">{{ $backgroundColor }}</span>
                            </span>
                        </label>
                        <label class="flex items-center gap-3 rounded-2xl bg-neutral-50 p-2.5 ring-1 ring-neutral-200 cursor-pointer">
                            <input type="color" wire:model.live.debounce.150ms="buttonColor" class="h-10 w-10 shrink-0 cursor-pointer rounded-xl border-0 bg-transparent p-0">
                            <span class="min-w-0">
                                <span class="block text-[12.5px] font-bold text-neutral-800">Destaque</span>
                                <span class="block text-[11.5px] uppercase text-neutral-400">{{ $buttonColor }}</span>
                            </span>
                        </label>
                    </div>
                    @error('backgroundColor') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                    @error('buttonColor') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                </section>

                @include('livewire.admin.hub-settings._save', ['target' => 'saveIdentity'])
            </form>

            {{-- Capa e história --}}
            <form x-show="tab === 'capa'" x-cloak wire:submit="saveIdentity" class="space-y-5">
                <section class="{{ $card }}">
                    <h2 class="text-[15px] font-extrabold text-neutral-900">Foto de capa</h2>
                    <p class="text-[13px] text-neutral-500 mt-0.5 mb-4">Fachada, ambiente ou equipe trabalhando. Deitada (horizontal), ideal 1600 × 900.</p>

                    @if ($cover || $currentCoverUrl)
                        <div class="relative overflow-hidden rounded-2xl ring-1 ring-neutral-200">
                            <img src="{{ $cover ? $cover->temporaryUrl() : $currentCoverUrl }}" alt="Capa do Hub" class="aspect-[16/9] w-full object-cover">
                            <div class="absolute bottom-3 right-3 flex gap-2">
                                <label class="cursor-pointer rounded-xl bg-white/95 px-3 py-1.5 text-xs font-bold text-neutral-800 shadow hover:bg-white">
                                    Trocar
                                    <input type="file" wire:model="cover" accept="image/png,image/jpeg,image/webp" class="sr-only">
                                </label>
                                @if (! $cover)
                                    <button type="button" wire:click="removeCover" wire:confirm="Remover a foto de capa?"
                                            class="rounded-xl bg-white/95 px-3 py-1.5 text-xs font-bold text-red-600 shadow hover:bg-white">Remover</button>
                                @endif
                            </div>
                            @if ($cover)
                                <span class="absolute left-3 top-3 rounded-full bg-amber-400 px-2.5 py-1 text-[11px] font-bold text-amber-950">Não salva ainda</span>
                            @endif
                        </div>
                    @else
                        <label class="flex aspect-[16/7] cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-neutral-200 bg-neutral-50 text-center transition hover:border-emerald-300 hover:bg-emerald-50/40">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-8 w-8 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" /></svg>
                            <span class="text-sm font-bold text-neutral-700">Escolher foto de capa</span>
                            <span class="text-xs text-neutral-400">JPG, PNG ou WEBP, até 12MB</span>
                            <input type="file" wire:model="cover" accept="image/png,image/jpeg,image/webp" class="sr-only">
                        </label>
                    @endif
                    <p wire:loading wire:target="cover" class="text-xs font-semibold text-emerald-600 mt-2">Enviando foto...</p>
                    @error('cover') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                    @if (! $hubAssistantEnabled)
                        <p class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">A capa e a história aparecem quando o Léo está ligado no Hub.</p>
                    @endif
                </section>

                <section class="{{ $card }}">
                    <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_14rem]">
                        <div>
                            <label class="{{ $label }}">Especialidades</label>
                            <input type="text" data-leo="hubSpecialties" data-leo-name="Especialidades" wire:model.live.debounce.400ms="hubSpecialties" maxlength="160" placeholder="Instalação · Manutenção · Higienização" class="{{ $input }}">
                            @error('hubSpecialties') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}">Cidade</label>
                            <input type="text" wire:model.live.debounce.400ms="hubCity" maxlength="80" placeholder="Florianópolis · SC" class="{{ $input }}">
                            @error('hubCity') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="{{ $hint }}">Separe as especialidades com “·”. Aparecem embaixo do nome.</p>

                    <div class="mt-5">
                        <label class="{{ $label }}">Nossa história</label>
                        <textarea data-leo="hubAbout" data-leo-name="Nossa história" wire:model.live.debounce.600ms="hubAbout" rows="5" maxlength="700"
                                  placeholder="Conte em 2 ou 3 frases quem vocês são e o que fazem de especial. Pode escrever ideias soltas e pedir pro Léo deixar elegante."
                                  class="{{ $input }} resize-none leading-relaxed"></textarea>
                        <div class="mt-1 flex justify-between gap-3 text-xs text-neutral-400">
                            <span>Toque no campo e peça pro Léo escrever ou melhorar.</span>
                            <span>{{ mb_strlen($hubAbout) }}/700</span>
                        </div>
                        @error('hubAbout') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </section>

                @include('livewire.admin.hub-settings._save', ['target' => 'saveIdentity'])
            </form>

            {{-- Contato --}}
            <form x-show="tab === 'contato'" x-cloak wire:submit="saveContact" class="space-y-5">
                <section class="{{ $card }}">
                    <div class="flex items-start gap-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[#25D366]/10 text-[#1da851]">
                            @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-5 w-5'])
                        </span>
                        <div class="min-w-0 flex-1">
                            <label class="{{ $label }}">WhatsApp da empresa</label>
                            <input type="tel" wire:model.live.debounce.400ms="whatsappNumber" placeholder="DDD + número, ex: 48999998888" class="{{ $input }}">
                            <p class="{{ $hint }}">Vira o botão de WhatsApp no topo do Hub.</p>
                            @error('whatsappNumber') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                <section class="{{ $card }}">
                    <div class="flex items-start gap-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-600">
                            @include('livewire.portal._lux-icon', ['i' => 'globe', 'c' => 'h-5 w-5'])
                        </span>
                        <div class="min-w-0 flex-1">
                            <label class="{{ $label }}">Site da empresa <span class="font-normal text-neutral-400">(opcional)</span></label>
                            <input type="url" inputmode="url" wire:model="websiteUrl" placeholder="ex: suaempresa.com.br" class="{{ $input }}">
                            <p class="{{ $hint }}">Aparece como um botão ao lado do WhatsApp no topo do Hub.</p>
                            @error('websiteUrl') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                <section class="{{ $card }}"
                         x-data="{
                            requesting: false,
                            request() {
                                this.requesting = true;
                                if (! ('geolocation' in navigator)) { this.requesting = false; $wire.locationPermissionWasDenied(); return; }
                                navigator.geolocation.getCurrentPosition(
                                    (pos) => { this.requesting = false; $wire.useDeviceLocation(pos.coords.latitude, pos.coords.longitude); },
                                    () => { this.requesting = false; $wire.locationPermissionWasDenied(); },
                                    { enableHighAccuracy: true, timeout: 10000 }
                                );
                            }
                         }">
                    <div class="flex items-start gap-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-600">
                            @include('livewire.portal._lux-icon', ['i' => 'pin', 'c' => 'h-5 w-5'])
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="{{ $label }}">Localização</p>
                            @if ($deviceLatitude !== null)
                                <div class="flex items-center justify-between gap-2 rounded-xl bg-emerald-50 px-3.5 py-3 ring-1 ring-emerald-200">
                                    <span class="text-sm font-semibold text-emerald-700">Localização atual capturada</span>
                                    <button type="button" wire:click="resetDeviceLocation" class="text-xs font-bold text-emerald-700 underline">Usar link do Maps</button>
                                </div>
                                <p class="{{ $hint }}">Salve pra confirmar.</p>
                            @else
                                <input type="text" wire:model.live.debounce.400ms="googleMapsUrl" placeholder="Cole o link de compartilhar do Google Maps" class="{{ $input }}">
                                @error('googleMapsUrl') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-2">
                                    <button type="button" @click="request()" :disabled="requesting"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3 py-2 text-[13px] font-bold text-neutral-700 ring-1 ring-neutral-200 hover:bg-neutral-50 transition disabled:opacity-50">
                                        @include('livewire.portal._lux-icon', ['i' => 'pin', 'c' => 'h-4 w-4'])
                                        <span x-text="requesting ? 'Buscando...' : 'Estou na empresa agora'"></span>
                                    </button>
                                    <span class="text-xs text-neutral-400">No Maps: abra sua empresa, toque em Compartilhar e copie o link.</span>
                                </div>
                                @if ($locationPermissionDenied)
                                    <p class="mt-2 text-xs text-amber-700">Não consegui acessar sua localização. Cole o link do Google Maps acima.</p>
                                @endif
                            @endif
                            <p class="{{ $hint }}">A cidade que aparece no Hub você escreve na aba “Capa e história”.</p>
                        </div>
                    </div>
                </section>

                @include('livewire.admin.hub-settings._save', ['target' => 'saveContact', 'leo' => false])
            </form>

            {{-- Atalhos --}}
            <div x-show="tab === 'atalhos'" x-cloak class="space-y-5">
                <form wire:submit="saveLinks" class="space-y-5">
                    <section class="{{ $card }} !p-2 sm:!p-3">
                        <div class="flex items-center justify-between gap-3 px-3 pt-2 pb-3">
                            <div class="min-w-0">
                                <h2 class="text-[15px] font-extrabold text-neutral-900">Atalhos do Hub</h2>
                                <p class="text-[13px] text-neutral-500 mt-0.5">
                                    @if ($hubAssistantEnabled)
                                        Botões redondos embaixo do Léo. Endereço e Orçamento viram as pílulas do topo.
                                    @else
                                        Os botões da sua página, na ordem em que aparecem.
                                    @endif
                                </p>
                            </div>
                            <button type="button" @click="adding = true"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-[#1f9e6b] px-3.5 py-2 text-[13px] font-bold text-white hover:bg-[#188a5e] transition">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                <span class="hidden sm:inline">Novo link</span>
                            </button>
                        </div>

                        {{-- wire:key inclui a ordem de propósito: força reconstruir a lista
                             depois de reordenar, senão o texto digitado "grudava" na linha vizinha. --}}
                        <div wire:key="hub-links-order-{{ implode('-', array_column($links, 'id')) }}" class="space-y-1.5">
                            @foreach ($links as $index => $link)
                                @php($isPill = $hubAssistantEnabled && in_array($link['type'], $pillTypes, true))
                                <div wire:key="hub-link-{{ $link['id'] }}" x-data="{ open: false }"
                                     class="rounded-2xl ring-1 transition {{ $isPill ? 'bg-neutral-50/70 ring-transparent opacity-70' : ($link['enabled'] ? 'bg-white ring-neutral-200/80' : 'bg-neutral-50 ring-transparent') }}">
                                    <div class="flex items-center gap-2.5 p-2.5 sm:gap-3">
                                        <div class="flex shrink-0 flex-col">
                                            <button type="button" wire:click="moveLink({{ $link['id'] }}, -1)" @disabled($loop->first) aria-label="Subir"
                                                    class="rounded-md p-0.5 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-900 disabled:opacity-20">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" /></svg>
                                            </button>
                                            <button type="button" wire:click="moveLink({{ $link['id'] }}, 1)" @disabled($loop->last) aria-label="Descer"
                                                    class="rounded-md p-0.5 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-900 disabled:opacity-20">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                            </button>
                                        </div>
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-neutral-100 text-neutral-700 [&_svg]:h-[18px] [&_svg]:w-[18px]">
                                            @if ($hubAssistantEnabled && isset($luxIcons[$link['type']]))
                                                @include('livewire.portal._lux-icon', ['i' => $luxIcons[$link['type']]])
                                            @else
                                                @include('livewire.portal._hub-icon', ['hubIcon' => $link['icon'] ?: match ($link['type']) { 'address' => 'map-pin', 'quick_quote' => 'whatsapp', 'scheduling' => 'calendar', 'catalog' => 'shop', 'portfolio' => 'camera', 'client_area' => 'user', default => 'link' }])
                                            @endif
                                        </span>
                                        <button type="button" @click="open = !open" class="min-w-0 flex-1 text-left">
                                            <span class="block truncate text-[14px] font-bold text-neutral-900">{{ $link['label'] ?: 'Sem nome' }}</span>
                                            <span class="block truncate text-[12px] text-neutral-400">
                                                @if ($isPill)
                                                    Fica no topo do Hub, sozinho (aba Contato)
                                                @elseif ($link['type'] === 'custom')
                                                    {{ preg_replace('#^https?://#', '', (string) $link['url']) }}
                                                @else
                                                    {{ $typeHints[$link['type']] ?? '' }}
                                                @endif
                                            </span>
                                        </button>
                                        <button type="button" @click="open = !open" aria-label="Editar"
                                                class="shrink-0 rounded-lg p-1.5 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-900 transition" :class="open && 'rotate-180'">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                        </button>
                                        <label @class(['shrink-0 cursor-pointer', 'hidden' => $isPill]) title="Mostrar no Hub">
                                            <input type="checkbox" wire:key="hub-link-{{ $link['id'] }}-enabled" wire:model.live="links.{{ $index }}.enabled" class="peer sr-only">
                                            <span class="relative block h-6 w-10 rounded-full bg-neutral-300 transition peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-[1.125rem]"></span>
                                        </label>
                                    </div>

                                    <div x-show="open" x-collapse x-cloak class="border-t border-neutral-100 px-3 pb-3.5 pt-3 sm:pl-[4.75rem]">
                                        @if ($link['type'] !== 'custom')
                                            <p class="mb-3 text-xs text-neutral-500">{{ $builtInDescriptions[$link['type']] ?? '' }}</p>
                                        @endif
                                        <div class="grid gap-2.5 sm:grid-cols-2">
                                            <div>
                                                <span class="mb-1 block text-[11.5px] font-bold text-neutral-500">Nome no botão</span>
                                                <input type="text" data-leo="links.{{ $index }}.label" data-leo-name="Nome do botão" wire:key="hub-link-{{ $link['id'] }}-label" wire:model.live.debounce.400ms="links.{{ $index }}.label" class="{{ $input }} !py-2">
                                            </div>
                                            <div @class(['hidden' => $hubAssistantEnabled && isset($luxIcons[$link['type']])])>
                                                <span class="mb-1 block text-[11.5px] font-bold text-neutral-500">Ícone</span>
                                                <select wire:key="hub-link-{{ $link['id'] }}-icon" wire:model.live="links.{{ $index }}.icon" class="{{ $input }} !py-2">
                                                    <option value="">Padrão</option>
                                                    @foreach ($iconOptions as $value => $optionLabel)
                                                        <option value="{{ $value }}">{{ $optionLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @if ($link['type'] === 'custom')
                                                <div class="sm:col-span-2">
                                                    <span class="mb-1 block text-[11.5px] font-bold text-neutral-500">Endereço do link</span>
                                                    <input type="url" wire:key="hub-link-{{ $link['id'] }}-url" wire:model="links.{{ $index }}.url" placeholder="https://..." class="{{ $input }} !py-2">
                                                </div>
                                            @endif
                                            <div class="sm:col-span-2">
                                                <span class="mb-1 block text-[11.5px] font-bold text-neutral-500">Descrição <span class="font-medium text-neutral-400">(visual antigo)</span></span>
                                                <input type="text" data-leo="links.{{ $index }}.description" data-leo-name="Descrição do botão" wire:key="hub-link-{{ $link['id'] }}-description" wire:model="links.{{ $index }}.description"
                                                       placeholder="{{ $link['type'] === 'client_area' ? 'Em branco = descrição automática' : '' }}" class="{{ $input }} !py-2">
                                            </div>
                                        </div>
                                        @if ($link['type'] === 'custom')
                                            <button type="button" wire:click="deleteLink({{ $link['id'] }})" wire:confirm="Excluir este link?"
                                                    class="mt-3 text-xs font-bold text-red-600 hover:underline">Excluir link</button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    @include('livewire.admin.hub-settings._save', ['target' => 'saveLinks'])
                </form>
            </div>
        </div>

        {{-- Prévia (desktop) --}}
        <aside class="hidden lg:block">
            <div class="sticky top-6">
                <p class="mb-3 flex items-center justify-center gap-2 text-[11px] font-extrabold uppercase tracking-[0.14em] text-neutral-400">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Prévia ao vivo
                </p>
                @include('livewire.admin.hub-settings._preview')
            </div>
        </aside>
    </div>

    {{-- Prévia (celular) --}}
    <div x-show="preview" x-cloak x-transition.opacity @keydown.escape.window="preview = false"
         class="lg:hidden fixed inset-0 z-50 flex flex-col items-center justify-center gap-4 bg-black/70 p-5 backdrop-blur-sm" @click.self="preview = false">
        <div class="w-full max-w-[340px]">@include('livewire.admin.hub-settings._preview')</div>
        <button type="button" @click="preview = false" class="rounded-full bg-white px-6 py-2.5 text-sm font-bold text-neutral-900">Fechar prévia</button>
    </div>

    {{-- Novo link --}}
    <div x-show="adding" x-cloak x-transition.opacity @keydown.escape.window="adding = false"
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 p-0 sm:p-4 backdrop-blur-sm" @click.self="adding = false">
        <form wire:submit="addLink" class="w-full max-w-md rounded-t-3xl sm:rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-neutral-100 px-5 py-4">
                <h2 class="text-[15px] font-extrabold text-neutral-900">Novo link no Hub</h2>
                <button type="button" @click="adding = false" class="text-neutral-400 hover:text-neutral-900" aria-label="Fechar">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div class="space-y-3 p-5">
                <div>
                    <input type="text" wire:model="newLabel" placeholder="Nome (ex: Cardápio, Site, YouTube)" class="{{ $input }}">
                    @error('newLabel') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <input type="url" wire:model="newUrl" placeholder="https://..." class="{{ $input }}">
                    @error('newUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <input type="text" wire:model="newDescription" placeholder="Descrição curta (opcional)" class="{{ $input }}">
                    @error('newDescription') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <select wire:model="newIcon" class="{{ $input }}">
                    @foreach ($iconOptions as $value => $optionLabel)
                        <option value="{{ $value }}">{{ $optionLabel }}</option>
                    @endforeach
                </select>
                <button type="submit" wire:loading.attr="disabled" wire:target="addLink" class="w-full rounded-xl bg-[#1f9e6b] py-3 text-sm font-bold text-white hover:bg-[#188a5e] transition disabled:opacity-50">Adicionar link</button>
            </div>
        </form>
    </div>

    <div x-data="{ shown: false }" x-on:saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak x-transition
         class="fixed bottom-24 lg:bottom-6 left-1/2 z-[60] -translate-x-1/2 inline-flex items-center gap-2 rounded-full bg-neutral-900 px-4 py-2.5 text-sm font-bold text-white shadow-xl">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4 text-emerald-400"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
        Salvo! Já está no seu Hub.
    </div>
</div>
