@php
    $wa = 'https://wa.me/'.config('assistente.landing.whatsapp').'?text='.rawurlencode('Olá! Estava conversando com o Léo no site e queria saber mais sobre o LSHubs.');
    $phrases = \App\Livewire\Public\LandingChat::TYPING;
@endphp
<div x-data="{
        open: false,
        chatId: null,
        vv: null,
        syncViewport() {
            const v = window.visualViewport;
            if (! v || window.innerWidth >= 640) { this.vv = null; return; }
            // Só acompanha o teclado enquanto o campo de digitar está em foco. Sem foco = teclado
            // fechado = tela cheia (o iPhone às vezes não avisa que o teclado fechou e o chat
            // ficava preso no meio da tela). Não dá pra comparar com innerHeight: no Safari ela
            // também encolhe com o teclado, e aí o teclado cobria a caixa de digitar.
            const typing = document.activeElement?.id === 'landing-chat-panel-input';
            if (! typing) { this.vv = null; this.$nextTick(() => window.dispatchEvent(new CustomEvent('landing-chat-viewport'))); return; }
            this.vv = { h: Math.round(v.height), top: Math.round(v.offsetTop) };
            this.$nextTick(() => window.dispatchEvent(new CustomEvent('landing-chat-viewport')));
        },
        openChat() {
            if (this.open) return;
            this.open = true;
            this.chatId = Date.now();
            history.pushState({ ...(history.state || {}), landingChat: this.chatId }, '');
        },
        closeChat() {
            if (! this.open) return;
            document.activeElement?.blur();
            this.open = false;
            if (this.chatId && history.state?.landingChat === this.chatId) history.back();
            this.chatId = null;
        },
        init() {
            if (history.state?.landingChat) { const { landingChat, ...rest } = history.state; history.replaceState(rest, ''); }
            window.addEventListener('popstate', () => { if (this.open && history.state?.landingChat !== this.chatId) { document.activeElement?.blur(); this.open = false; this.chatId = null; } });
            this.syncViewport();
            window.visualViewport?.addEventListener('resize', () => this.syncViewport());
            window.addEventListener('resize', () => this.syncViewport());
            // Teclado abriu/fechou: confere de novo depois da animação dele.
            document.addEventListener('focusin', () => { setTimeout(() => this.syncViewport(), 60); setTimeout(() => this.syncViewport(), 400); });
            document.addEventListener('focusout', () => { setTimeout(() => this.syncViewport(), 60); setTimeout(() => this.syncViewport(), 400); });
        },
     }"
     x-effect="document.body.style.overflow = open ? 'hidden' : ''"
     x-on:keydown.escape.window="closeChat()">

    {{-- Barra do Léo --}}
    <form wire:submit="send" @submit="openChat(); $nextTick(() => document.getElementById('landing-chat-panel-input')?.focus())" class="relative">
        <label for="landing-chat-input" class="sr-only">Pergunte ao Léo</label>
        <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2">
            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-10 w-10 rounded-full">
        </span>
        <input id="landing-chat-input" type="text" wire:model="input" autocomplete="off" wire:ignore.self
               maxlength="{{ config('assistente.landing.max_input_chars') }}"
               placeholder="{{ $phrases[0][1] }}"
               x-data="{
                   phrases: @js($phrases),
                   wait(ms) { return new Promise(r => setTimeout(r, ms)); },
                   // Usa a frase completa só se couber inteira no campo; senão, a curta.
                   fit(pair) {
                       const cs = getComputedStyle($el);
                       const room = $el.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight) - 12;
                       const ctx = (this._ctx ||= document.createElement('canvas').getContext('2d'));
                       ctx.font = `400 ${cs.fontSize} ${cs.fontFamily}`;
                       return ctx.measureText(pair[0] + '|').width <= room ? pair[0] : pair[1];
                   },
                   busy() { return document.activeElement === $el || $el.value !== ''; },
                   async init() {
                       if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                       let i = 0;
                       await this.wait(1200);
                       while ($el.isConnected) {
                           if (this.busy()) { $el.placeholder = 'Escreva sua pergunta…'; await this.wait(500); continue; }
                           const phrase = this.fit(this.phrases[i % this.phrases.length]);
                           let stopped = false;
                           for (let k = 1; k <= phrase.length; k++) {
                               if (this.busy()) { stopped = true; break; }
                               $el.placeholder = phrase.slice(0, k) + '|';
                               await this.wait(38 + Math.random() * 40);
                           }
                           if (stopped) continue;
                           $el.placeholder = phrase;
                           await this.wait(2200);
                           for (let k = phrase.length; k >= 0 && ! this.busy(); k--) { $el.placeholder = phrase.slice(0, k) + (k ? '|' : ''); await this.wait(16); }
                           await this.wait(300);
                           i++;
                       }
                   },
               }"
               class="w-full rounded-full bg-white pl-[3.75rem] pr-16 py-[1.15rem] text-[16px] font-medium text-slate-900 placeholder:font-normal placeholder:text-slate-400 shadow-[0_18px_50px_-20px_rgba(15,23,42,0.35)] ring-1 ring-slate-900/[0.07] focus:outline-none focus:ring-2 focus:ring-emerald-400/60 transition">
        <button type="submit" aria-label="Perguntar ao Léo"
                class="absolute right-2 top-1/2 -translate-y-1/2 flex h-11 w-11 items-center justify-center rounded-full text-white transition hover:scale-105 active:scale-95"
                style="background: linear-gradient(135deg, #10b981, #0d7a5f); box-shadow: 0 10px 22px -10px #0d7a5f;">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-[18px] w-[18px]"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
        </button>
    </form>

    {{-- Sugestões numa linha, arrastando pro lado --}}
    <div class="mt-3 flex gap-2 overflow-x-auto -mx-5 px-5 sm:mx-0 sm:px-0 sm:flex-wrap sm:justify-center" style="scroll-padding-inline: 1.25rem; scrollbar-width: none;">
        @if (collect($messages)->isNotEmpty())
            <button type="button" @click="openChat()"
                    class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-[13px] font-semibold text-white transition hover:brightness-110"
                    style="background: linear-gradient(135deg, #10b981, #0d7a5f);">
                Continuar conversa com o Léo
            </button>
        @endif
        @foreach (\App\Livewire\Public\LandingChat::SUGGESTIONS as $suggestion)
            @if ($suggestion === \App\Livewire\Public\LandingChat::VIDEO_SUGGESTION)
                <button type="button" wire:click="ask(@js($suggestion))" @click="openChat()"
                        class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 rounded-full bg-slate-900 px-3.5 py-2 text-[13px] font-semibold text-white shadow-sm hover:bg-slate-700 transition">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5 text-emerald-400"><path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l11.1-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14Z" /></svg>
                    {{ $suggestion }}
                </button>
                @continue
            @endif
            <button type="button" wire:click="ask(@js($suggestion))" @click="openChat()"
                    class="shrink-0 whitespace-nowrap rounded-full bg-white/80 backdrop-blur px-3.5 py-2 text-[13px] font-medium text-slate-700 ring-1 ring-slate-900/[0.07] shadow-sm hover:bg-white hover:text-slate-900 transition">
                {{ $suggestion }}
            </button>
        @endforeach
    </div>

    {{-- Conversa --}}
    @teleport('body')
    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[60] flex sm:items-center sm:justify-center sm:p-6 bg-slate-900/40 backdrop-blur-sm"
         :style="{ top: vv ? vv.top + 'px' : '', height: vv ? vv.h + 'px' : '', bottom: vv ? 'auto' : '' }"
         @click.self="closeChat()">
        <div class="relative flex flex-col w-full h-full sm:h-[82vh] sm:max-w-lg sm:rounded-[28px] overflow-hidden bg-white text-slate-900 shadow-2xl"
             role="dialog" aria-modal="true" aria-label="Conversa com o Léo">

            <div class="flex items-center gap-3 px-4 py-3 shrink-0 border-b border-slate-100" style="padding-top: max(0.75rem, env(safe-area-inset-top));">
                <button type="button" @click="closeChat()" @touchend.prevent="closeChat()" aria-label="Voltar para o site"
                        class="-ml-2 flex h-11 items-center gap-0.5 rounded-full pl-1.5 pr-2.5 text-[13px] font-semibold text-slate-600 hover:text-slate-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                    Voltar
                </button>
                <span class="relative shrink-0">
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-10 w-10 rounded-full">
                    <span class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                </span>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-bold truncate">Léo <span class="font-normal text-slate-400">· LSHubs</span></div>
                    <div class="text-[11px] text-slate-500">Assistente virtual · online</div>
                </div>
                <button type="button" @click="$dispatch('open-report', { flag: null })" aria-label="Relatar um problema" title="Relatar um problema"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-red-50 hover:text-red-600"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" /></svg></button>
            </div>

            <div class="flex-1 overflow-y-auto px-4 py-4 space-y-3 bg-slate-50/60"
                 x-effect="open; $wire.messages.length; $wire.waiting; $nextTick(() => $el.scrollTo({ top: $el.scrollHeight }))"
                 @landing-chat-viewport.window="$el.scrollTo({ top: $el.scrollHeight })"
                 x-on:leo-scroll="$nextTick(() => $el.scrollTo({ top: $el.scrollHeight, behavior: 'smooth' }))"
                 aria-live="polite">
                <div class="flex items-start gap-2">
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 mt-0.5 rounded-full shrink-0">
                    <div class="max-w-[85%] rounded-2xl rounded-tl-md bg-white ring-1 ring-slate-100 px-3.5 py-2.5 text-[14px] leading-relaxed shadow-sm">
                        Olá! Sou o <strong>Léo</strong>, assistente virtual do LSHubs. Me conta que tipo de negócio você tem que eu te mostro, com as telas do sistema, como ele funcionaria pra você.
                    </div>
                </div>

                @foreach ($messages as $message)
                    @if ($message['role'] === 'user')
                        <div class="flex justify-end" wire:key="msg-{{ $loop->index }}">
                            <div class="max-w-[85%] rounded-2xl rounded-tr-md px-3.5 py-2.5 text-[14px] leading-relaxed text-white" style="background: linear-gradient(135deg, #10b981, #0d7a5f);">
                                {{ $message['text'] }}
                            </div>
                        </div>
                    @else
                        @php($view = $this->present($message['text']))
                        <div class="flex items-start gap-2" wire:key="msg-{{ $loop->index }}">
                            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 mt-0.5 rounded-full shrink-0">
                            <div class="flex flex-col items-start gap-2 flex-1 min-w-0" x-data="leoTyping(@js($view['html'] !== '' ? \App\Support\ChatText::lengths(\App\Support\ChatText::chunks($view['html'])) : [0]), {{ $loop->last ? 'true' : 'false' }})">
                                @if ($view['html'] !== '')
                                    @foreach (\App\Support\ChatText::chunks($view['html']) as $part)
                                        <div x-show="shown > {{ $loop->index }}" x-transition.opacity.duration.200ms class="max-w-[90%] rounded-2xl rounded-tl-md bg-white ring-1 ring-slate-100 px-3.5 py-2.5 text-[14px] leading-relaxed shadow-sm [&_strong]:font-semibold">
                                            {!! $part !!}
                                        </div>
                                    @endforeach
                                @endif
                                <div x-show="typing" x-cloak class="rounded-2xl rounded-tl-md bg-white ring-1 ring-slate-100 px-4 py-3 flex items-center gap-1 shadow-sm" aria-label="Digitando">
                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400 animate-bounce"></span>
                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 120ms;"></span>
                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 240ms;"></span>
                                </div>
                                <div x-show="done" class="contents">
                                @if ($view['html'] !== '')
                                    <button type="button" @click="$dispatch('open-report', { flag: {{ $loop->index }} })" class="-mt-1 px-1 text-[11px] font-medium text-slate-400 transition hover:text-red-600">Resposta errada?</button>
                                @endif

                                @foreach ($view['screens'] as $screen)
                                    @if ($screen['url'])
                                        <figure class="w-[70%] max-w-[240px] rounded-[22px] overflow-hidden bg-slate-900 p-1.5 shadow-xl">
                                            <a href="{{ $screen['url'] }}" target="_blank" rel="noopener">
                                                <img src="{{ $screen['url'] }}" alt="Tela do LSHubs: {{ $screen['label'] }}" loading="lazy" class="block w-full h-auto max-h-[22rem] object-cover object-top rounded-[16px]">
                                            </a>
                                            <figcaption class="px-2 pt-1.5 pb-0.5 text-[11px] font-medium text-slate-300">{{ $screen['label'] }}</figcaption>
                                        </figure>
                                    @endif
                                @endforeach

                                @if (in_array('video', $view['actions'], true))
                                    {{-- Vídeo do Léo na prática, tocando dentro da conversa. Só carrega o YouTube no play. --}}
                                    <div x-data="{ playing: false }" class="w-[62%] max-w-[230px] overflow-hidden rounded-[22px] bg-black p-1.5 shadow-xl">
                                        <div class="relative aspect-[9/16] overflow-hidden rounded-[16px] bg-black">
                                            <template x-if="playing">
                                                <iframe src="https://www.youtube-nocookie.com/embed/{{ \App\Livewire\Public\LandingChat::VIDEO_ID }}?autoplay=1&rel=0&playsinline=1&modestbranding=1"
                                                        title="O Léo na prática para os lojistas" class="absolute inset-0 h-full w-full" frameborder="0"
                                                        allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                                            </template>
                                            <button type="button" x-show="! playing" @click="playing = true" class="group absolute inset-0 block h-full w-full" aria-label="Assistir ao vídeo do Léo">
                                                <img src="/img/demo/leo-video-capa.webp?v=2" alt="" loading="lazy" class="h-full w-full object-cover">
                                                <span class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></span>
                                                <span class="absolute left-1/2 top-1/2 flex h-14 w-14 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 shadow-2xl transition group-hover:scale-110">
                                                    <svg viewBox="0 0 24 24" fill="#059669" class="ml-0.5 h-7 w-7"><path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l11.1-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14Z" /></svg>
                                                </span>
                                                <span class="absolute inset-x-0 bottom-3 text-center text-[12px] font-bold text-white">▶ Assistir · 1 min</span>
                                            </button>
                                        </div>
                                    </div>
                                @endif

                                @if (array_diff($view['actions'], ['video']))
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($view['actions'] as $action)
                                            @if ($action === 'cadastro')
                                                <a href="{{ route('signup') }}" class="rounded-full px-3.5 py-1.5 text-[12.5px] font-semibold text-white transition hover:brightness-110" style="background: linear-gradient(135deg, #10b981, #0d7a5f);">Testar grátis por 14 dias</a>
                                            @elseif ($action === 'ao_vivo')
                                                <a href="{{ $demoUrl }}" target="_blank" rel="noopener" class="rounded-full bg-white px-3.5 py-1.5 text-[12.5px] font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 transition">Ver um cliente real ao vivo</a>
                                            @elseif ($action === 'whatsapp')
                                                <a href="{{ $wa }}" target="_blank" rel="noopener" class="rounded-full bg-white px-3.5 py-1.5 text-[12.5px] font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 transition">Falar no WhatsApp</a>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach

                @if ($waiting)
                    <div class="flex items-start gap-2" wire:key="typing">
                        <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full shrink-0">
                        <div class="rounded-2xl rounded-tl-md bg-white ring-1 ring-slate-100 px-4 py-3 flex items-center gap-1 shadow-sm" aria-label="Digitando">
                            @foreach ([0, 120, 240] as $delay)
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: {{ $delay }}ms;"></span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="shrink-0 px-3 pt-2.5 border-t border-slate-100 bg-white" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom));">
                @if ($this->limitReached())
                    <div class="py-2 text-[13px] text-center text-slate-500">
                        Gostou? <a href="{{ route('signup') }}" class="font-semibold text-emerald-700">Crie seu Hub grátis</a>
                        ou <a href="{{ $wa }}" target="_blank" rel="noopener" class="font-semibold text-emerald-700">fale com a gente no WhatsApp</a>.
                    </div>
                @else
                    {{-- Ao enviar, o campo recebe o foco no mesmo toque (não depois, num $nextTick):
                         é o único jeito que o iPhone aceita pra manter o teclado aberto entre uma
                         mensagem e outra. --}}
                    <form wire:submit="send" x-on:submit="$refs.chatInput.focus()" class="flex items-center gap-2">
                        <label for="landing-chat-panel-input" class="sr-only">Sua mensagem</label>
                        <input id="landing-chat-panel-input" x-ref="chatInput" enterkeyhint="send" type="text" wire:model="input" autocomplete="off"
                               maxlength="{{ config('assistente.landing.max_input_chars') }}" placeholder="Escreva sua mensagem..."
                               class="flex-1 min-w-0 rounded-full bg-slate-100 px-4 py-3 text-[16px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/50">
                        <button type="submit" @disabled($waiting) aria-label="Enviar"
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-white transition disabled:opacity-50" style="background: linear-gradient(135deg, #10b981, #0d7a5f);">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" /></svg>
                        </button>
                    </form>
                    <p class="mt-1.5 text-center text-[10.5px] text-slate-400">Pra conhecer o LSHubs, você não precisa informar nenhum dado pessoal.</p>
                @endif
            </div>
        </div>
    </div>
    @endteleport

    @include('livewire._report-problem', ['accent' => '#0d7a5f', 'accentText' => '#ffffff', 'askContact' => true])
</div>
