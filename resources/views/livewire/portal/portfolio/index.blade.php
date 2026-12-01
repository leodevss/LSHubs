@php
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $bg = $theme['background'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 10%, transparent);";
    $soft = "color: color-mix(in srgb, {$fg} 62%, transparent);";
    $ids = $items->pluck('id')->values();
@endphp
<div class="-mt-4 pb-6"
     x-data="{
        open: null,
        ids: @js($ids),
        copied: false,
        init() {
            const id = Number(new URLSearchParams(location.search).get('ver'));
            // Chegou direto num guia (link do Léo, compartilhado): por baixo fica a
            // lista, assim o voltar fecha a leitura em vez de não ir pra lugar nenhum.
            if (id && this.ids.includes(id)) {
                const list = new URL(location.href); list.searchParams.delete('ver');
                history.replaceState(null, '', list);
                history.pushState({ portfolio: id }, '', location.pathname + '?ver=' + id);
                this.show(id);
            }
            window.addEventListener('popstate', (e) => { this.show(e.state && e.state.portfolio ? e.state.portfolio : null); });
        },
        show(id) {
            this.open = id;
            document.documentElement.style.overflow = id ? 'hidden' : '';
            if (id) this.$nextTick(() => { const el = document.getElementById('leitura-' + id); if (el) el.scrollTop = 0; });
        },
        read(id) {
            const url = new URL(location.href); url.searchParams.set('ver', id);
            if (this.open) history.replaceState({ portfolio: id }, '', url); else history.pushState({ portfolio: id }, '', url);
            this.show(id);
        },
        close() {
            if (history.state && history.state.portfolio) { history.back(); return; }
            const url = new URL(location.href); url.searchParams.delete('ver'); history.replaceState(null, '', url); this.show(null);
        },
        {{-- Voltar do topo: volta pra página de onde veio (no mesmo site); sem isso, vai pro Hub. --}}
        leave(e) {
            let from = null;
            try { from = document.referrer ? new URL(document.referrer) : null; } catch (err) {}
            if (from && from.host === location.host && from.pathname !== location.pathname && history.length > 1) { e.preventDefault(); history.back(); }
        },
        share(title) {
            const data = { title: title, url: location.href };
            if (navigator.share) { navigator.share(data).catch(() => {}); return; }
            navigator.clipboard?.writeText(data.url); this.copied = true; setTimeout(() => this.copied = false, 2000);
        }
     }"
     @keydown.escape.window="open && close()">

    {{-- Cabeçalho --}}
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('portal.hub') }}" @click="leave($event)" class="ardesk-fade-up inline-flex h-10 w-10 items-center justify-center rounded-full transition hover:scale-105" style="{{ $glass }}" aria-label="Voltar">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
        </a>
        <p class="ardesk-fade-up mt-6 text-[11px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }}; animation-delay: 40ms;">
            {{ $isGuide ? 'Guias' : 'Portfólio' }} · {{ $tenant->name }}
        </p>
        <h1 class="ardesk-fade-up mt-2 text-[34px] sm:text-[42px] font-extrabold leading-[1.05] tracking-tight" style="{{ $display }} animation-delay: 80ms;">{{ $pageTitle }}</h1>
        <p class="ardesk-fade-up mt-2 text-[15px] font-medium" style="{{ $soft }} animation-delay: 120ms;">{{ $pageSubtitle }}</p>
    </div>

    @if ($items->isEmpty())
        <div class="mx-auto mt-10 max-w-3xl rounded-3xl p-10 text-center" style="{{ $glass }}">
            <p class="text-sm font-semibold" style="{{ $soft }}">Nada publicado por aqui ainda.</p>
        </div>
    @elseif ($isGuide)
        {{-- Guias: lista editorial --}}
        <div class="mx-auto mt-8 max-w-3xl space-y-3">
            @foreach ($items as $item)
                <button type="button" @click="read({{ $item['id'] }})"
                        class="ardesk-fade-up group flex w-full items-center gap-4 rounded-3xl p-3 pr-4 text-left transition duration-300 hover:-translate-y-0.5 sm:p-4"
                        style="{{ $glass }} animation-delay: {{ 140 + min($loop->index, 8) * 50 }}ms;">
                    @if ($item['thumb'])
                        <img src="{{ $item['thumb'] }}" alt="" loading="lazy" decoding="async" class="h-20 w-20 shrink-0 rounded-2xl object-cover sm:h-24 sm:w-24">
                    @else
                        <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl text-2xl font-black sm:h-24 sm:w-24"
                              style="{{ $display }} background-color: color-mix(in srgb, {{ $btn }} 14%, transparent); color: {{ $btn }};">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="block text-[16.5px] font-extrabold leading-snug sm:text-[18px]" style="{{ $display }}">{{ $item['title'] }}</span>
                        <span class="mt-1 block text-[13px] leading-snug line-clamp-2" style="{{ $soft }}">{{ $item['excerpt'] }}</span>
                        <span class="mt-2 inline-flex items-center gap-1.5 text-[11.5px] font-bold" style="color: {{ $btn }};">
                            @include('livewire.portal._lux-icon', ['i' => 'clock', 'c' => 'h-3.5 w-3.5'])
                            {{ $item['minutes'] }} min de leitura
                        </span>
                    </span>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition group-hover:translate-x-0.5" style="background-color: color-mix(in srgb, {{ $btn }} 14%, transparent); color: {{ $btn }};">
                        @include('livewire.portal._lux-icon', ['i' => 'chevron', 'c' => 'h-4 w-4'])
                    </span>
                </button>
            @endforeach
        </div>
    @else
        {{-- Galeria de trabalhos --}}
        <div class="mt-8 columns-2 gap-3 sm:columns-3 lg:columns-4 [&>*]:mb-3">
            @foreach ($items as $item)
                <button type="button" @click="read({{ $item['id'] }})"
                        class="ardesk-fade-up group relative block w-full break-inside-avoid overflow-hidden rounded-3xl text-left"
                        style="{{ $glass }} animation-delay: {{ 140 + min($loop->index, 8) * 50 }}ms;">
                    @if ($item['thumb'])
                        <img src="{{ $item['thumb'] }}" alt="{{ $item['title'] }}" loading="lazy" decoding="async"
                             class="w-full {{ $loop->index % 3 === 0 ? 'aspect-[4/5]' : 'aspect-square' }} object-cover transition duration-700 group-hover:scale-105">
                    @else
                        <span class="flex aspect-square w-full items-center justify-center text-4xl font-black" style="{{ $display }} color: {{ $btn }};">{{ mb_substr($item['title'], 0, 1) }}</span>
                    @endif
                    <span class="absolute inset-x-0 bottom-0 p-3 pt-10 text-[13px] font-extrabold leading-snug text-white" style="{{ $display }} background: linear-gradient(to top, rgba(0,0,0,0.72), transparent);">
                        {{ $item['title'] }}
                        @if (count($item['photos']) > 1)
                            <span class="mt-0.5 block text-[11px] font-semibold opacity-75">{{ count($item['photos']) }} fotos</span>
                        @endif
                    </span>
                </button>
            @endforeach
        </div>
    @endif

    {{-- Chamada final --}}
    @if ($whatsapp && $items->isNotEmpty())
        <div class="mx-auto mt-10 max-w-3xl rounded-3xl p-6 text-center sm:p-8" style="{{ $glass }}">
            <p class="text-[20px] font-extrabold" style="{{ $display }}">{{ $isGuide ? 'Ficou alguma dúvida?' : 'Gostou do que viu?' }}</p>
            <p class="mt-1 text-sm" style="{{ $soft }}">{{ $isGuide ? 'A gente explica seu caso direitinho, sem compromisso.' : 'Conte o que você precisa e a gente faz um orçamento.' }}</p>
            <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"
               class="mt-5 inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm font-extrabold transition hover:brightness-110 active:scale-95"
               style="background-color: {{ $btn }}; color: {{ $theme['text'] }};">
                @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-4 w-4'])
                Falar no WhatsApp
            </a>
        </div>
    @endif

    {{-- Leitura --}}
    @foreach ($items as $item)
        @php($next = $items[($loop->index + 1) % $items->count()])
        <div x-show="open === {{ $item['id'] }}" x-cloak
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-6" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 sm:flex sm:items-center sm:justify-center sm:p-6" style="background-color: rgba(0,0,0,0.55);" @click.self="close()"
             role="dialog" aria-modal="true" aria-label="{{ $item['title'] }}">
            <article id="leitura-{{ $item['id'] }}" class="relative h-full w-full overflow-y-auto overscroll-contain sm:h-auto sm:max-h-[90vh] sm:max-w-2xl sm:rounded-[2rem]"
                     style="background-color: {{ $bg }}; color: {{ $fg }}; box-shadow: 0 30px 80px -20px rgba(0,0,0,0.6);">

                {{-- Barra do topo --}}
                <div class="sticky top-0 z-10 flex items-center justify-between gap-3 px-4 py-3"
                     style="background: linear-gradient(to bottom, {{ $item['photos'] ? 'rgba(0,0,0,0.45)' : $bg }}, transparent);">
                    <button type="button" @click="close()" aria-label="Voltar"
                            class="flex h-10 w-10 items-center justify-center rounded-full backdrop-blur-md transition hover:scale-105"
                            style="{{ $item['photos'] ? 'background-color: rgba(0,0,0,0.35); color: #fff;' : $glass }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                    </button>
                    <button type="button" @click="share(@js($item['title']))" aria-label="Compartilhar"
                            class="flex h-10 items-center gap-1.5 rounded-full px-3.5 text-[12px] font-bold backdrop-blur-md transition hover:scale-105"
                            style="{{ $item['photos'] ? 'background-color: rgba(0,0,0,0.35); color: #fff;' : $glass }}">
                        @include('livewire.portal._lux-icon', ['i' => 'share', 'c' => 'h-4 w-4'])
                        <span x-text="copied ? 'Link copiado' : 'Compartilhar'">Compartilhar</span>
                    </button>
                </div>

                {{-- Fotos --}}
                @if ($item['photos'])
                    <div class="-mt-16" x-data="{ i: 0 }">
                        {{-- Foto inteira (sem cortar -- muita gente usa arte com texto), com o
                             fundo preenchido pela própria foto desfocada. --}}
                        <div class="relative aspect-[4/3] overflow-hidden sm:aspect-[16/10]">
                            @foreach ($item['photos'] as $p => $url)
                                <div x-show="i === {{ $p }}" class="absolute inset-0">
                                    <img src="{{ $url }}" alt="" aria-hidden="true" loading="lazy" class="absolute inset-0 h-full w-full scale-110 object-cover opacity-60 blur-2xl">
                                    <img src="{{ $url }}" alt="" loading="lazy" decoding="async" class="relative h-full w-full object-contain pt-14 pb-6">
                                </div>
                            @endforeach
                            <div class="absolute inset-x-0 bottom-0 h-24" style="background: linear-gradient(to top, {{ $bg }}, transparent);"></div>
                            @if (count($item['photos']) > 1)
                                <div class="absolute inset-x-0 bottom-3 flex justify-center gap-1.5">
                                    @foreach ($item['photos'] as $p => $url)
                                        <button type="button" @click="i = {{ $p }}" class="h-1.5 rounded-full transition-all" :class="i === {{ $p }} ? 'w-5' : 'w-1.5 opacity-40'" style="background-color: {{ $fg }};" aria-label="Foto {{ $p + 1 }}"></button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="px-6 pb-8 sm:px-10 {{ $item['photos'] ? 'pt-2' : 'pt-4' }}">
                    @if ($isGuide)
                        <p class="text-[11px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">Guia · {{ $item['minutes'] }} min de leitura</p>
                    @endif
                    <h2 class="mt-2 text-[27px] font-extrabold leading-[1.12] tracking-tight sm:text-[32px]" style="{{ $display }}">{{ $item['title'] }}</h2>

                    <div class="mt-6 space-y-5 text-[15.5px] leading-[1.7]">
                        @foreach ($item['blocks'] as $block)
                            @if ($block['type'] === 'heading')
                                <h3 class="flex items-center gap-2.5 pt-3 text-[17px] font-extrabold leading-snug" style="{{ $display }}">
                                    <span class="h-5 w-1 shrink-0 rounded-full" style="background-color: {{ $btn }};"></span>
                                    {{ $block['text'] }}
                                </h3>
                            @elseif ($block['type'] === 'list' && $block['table'])
                                <div class="overflow-hidden rounded-2xl" style="{{ $glass }}">
                                    @foreach ($block['rows'] as $row)
                                        <div class="flex items-baseline justify-between gap-4 px-4 py-3 {{ $loop->last ? '' : 'border-b' }}" style="border-color: color-mix(in srgb, {{ $fg }} 9%, transparent);">
                                            <span class="min-w-0 text-[14.5px] leading-snug">{{ $row['label'] }}</span>
                                            @if ($row['value'])
                                                <span class="shrink-0 text-right text-[14.5px] font-extrabold" style="color: {{ $btn }};">{{ $row['value'] }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($block['type'] === 'list')
                                <ul class="space-y-2.5">
                                    @foreach ($block['items'] as $listItem)
                                        <li class="flex items-start gap-3">
                                            <span class="mt-[3px] flex h-5 w-5 shrink-0 items-center justify-center rounded-full" style="background-color: color-mix(in srgb, {{ $btn }} 16%, transparent); color: {{ $btn }};">
                                                @include('livewire.portal._lux-icon', ['i' => 'check', 'c' => 'h-3 w-3'])
                                            </span>
                                            <span class="min-w-0" style="color: color-mix(in srgb, {{ $fg }} 85%, transparent);">{{ $listItem }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p style="color: color-mix(in srgb, {{ $fg }} 85%, transparent);">{{ $block['text'] }}</p>
                            @endif
                        @endforeach
                    </div>

                    @if ($whatsapp)
                        <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Olá! Li "'.$item['title'].'" no site e queria saber mais.') }}" target="_blank" rel="noopener"
                           class="mt-8 flex items-center justify-center gap-2 rounded-2xl py-3.5 text-[15px] font-extrabold transition hover:brightness-110 active:scale-[0.98]"
                           style="background-color: {{ $btn }}; color: {{ $theme['text'] }};">
                            @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-5 w-5'])
                            {{ $isGuide ? 'Tirar dúvida no WhatsApp' : 'Quero um orçamento' }}
                        </a>
                    @endif

                    @if ($items->count() > 1)
                        <button type="button" @click="read({{ $next['id'] }})" class="group mt-4 flex w-full items-center gap-3 rounded-2xl p-3 text-left transition hover:-translate-y-0.5" style="{{ $glass }}">
                            @if ($next['thumb'])
                                <img src="{{ $next['thumb'] }}" alt="" loading="lazy" class="h-12 w-12 shrink-0 rounded-xl object-cover">
                            @endif
                            <span class="min-w-0 flex-1">
                                <span class="block text-[11px] font-bold uppercase tracking-[0.12em]" style="{{ $soft }}">{{ $isGuide ? 'Próximo guia' : 'Próximo trabalho' }}</span>
                                <span class="block truncate text-[14.5px] font-extrabold" style="{{ $display }}">{{ $next['title'] }}</span>
                            </span>
                            <span style="color: {{ $btn }};">@include('livewire.portal._lux-icon', ['i' => 'arrow', 'c' => 'h-4 w-4'])</span>
                        </button>
                    @endif
                </div>
            </article>
        </div>
    @endforeach
</div>
