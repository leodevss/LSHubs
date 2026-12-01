@php
    $theme = \App\Support\HubTheme::current();
    $fg = $theme['foreground'];
    $bubble = "background-color: color-mix(in srgb, {$fg} 8%, transparent);";
    $ring = "box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 14%, transparent);";
    $placeholder = match ($verifyStep) { 'cpf' => 'Digite seu CPF (só números)', 'phone' => '4 últimos dígitos do telefone', default => 'Escreva sua mensagem...' };
    $hasConversation = collect($messages)->whereIn('role', ['user', 'model'])->isNotEmpty();
    $customer = $this->verifiedCustomer();
    $capabilities = $this->capabilities();
@endphp
<div x-data="{
        open: false,
        vv: null,
        {{-- No celular, a janela acompanha a área visível da tela: quando o
             teclado abre, ela encolhe e a caixa de digitar fica logo acima dele
             (altura fixa em 100dvh não encolhe no iPhone, e o teclado cobria tudo). --}}
        syncViewport() {
            const v = window.visualViewport;
            if (! v || window.innerWidth >= 640) { this.vv = null; return; }
            // Só acompanha o teclado enquanto o campo de digitar está em foco. Sem foco = teclado
            // fechado = tela cheia (o iPhone às vezes não avisa que o teclado fechou e o chat
            // ficava preso no meio da tela). Não dá pra comparar com innerHeight: no Safari ela
            // também encolhe com o teclado, e aí o teclado cobria a caixa de digitar.
            const typing = document.activeElement?.id === 'hub-chat-panel-input';
            if (! typing) { this.vv = null; this.$nextTick(() => window.dispatchEvent(new CustomEvent('hub-chat-viewport'))); return; }
            this.vv = { h: Math.round(v.height), top: Math.round(v.offsetTop) };
            this.$nextTick(() => window.dispatchEvent(new CustomEvent('hub-chat-viewport')));
        },
        {{-- A conversa entra no histórico do navegador: o gesto/botão de voltar
             do celular (e do navegador do Instagram) fecha a conversa e volta pro
             Hub, em vez de sair da página. --}}
        chatId: null,
        {{-- Mensagem que o cliente acabou de mandar: aparece NA HORA (com o "digitando"),
             antes do servidor responder -- some sozinha quando a resposta chega. --}}
        pending: null,
        optimistic(text) {
            const t = (text || '').trim();
            if (! t) return;
            this.pending = t;
            clearTimeout(this._pt); this._pt = setTimeout(() => this.pending = null, 8000);
        },
        openChat() {
            if (this.open) return;
            this.open = true;
            this.chatId = Date.now();
            history.pushState({ ...(history.state || {}), hubChat: this.chatId }, '');
        },
        closeChat() {
            if (! this.open) return;
            document.activeElement?.blur();
            this.open = false;
            if (this.chatId && history.state?.hubChat === this.chatId) history.back();
            this.chatId = null;
        },
        init() {
            // Registro velho de conversa no histórico (página recarregada ou
            // reaberta pelo Instagram) é limpo -- senão o botão voltar se perdia.
            if (history.state?.hubChat) {
                const { hubChat, ...rest } = history.state;
                history.replaceState(rest, '');
            }
            // Voltar do navegador/gesto/Instagram: qualquer saída da entrada desta conversa fecha.
            window.addEventListener('popstate', () => {
                if (this.open && history.state?.hubChat !== this.chatId) { document.activeElement?.blur(); this.open = false; this.chatId = null; }
            });
            window.addEventListener('pageshow', (e) => { if (e.persisted) { this.open = false; this.chatId = null; } });
            this.syncViewport();
            window.visualViewport?.addEventListener('resize', () => this.syncViewport());
            window.visualViewport?.addEventListener('scroll', () => this.syncViewport());
            window.addEventListener('resize', () => this.syncViewport());
            // Teclado abriu/fechou: confere de novo depois da animação dele.
            document.addEventListener('focusin', () => { setTimeout(() => this.syncViewport(), 60); setTimeout(() => this.syncViewport(), 400); });
            document.addEventListener('focusout', () => { setTimeout(() => this.syncViewport(), 60); setTimeout(() => this.syncViewport(), 400); });
        },
     }"
     x-effect="document.body.style.overflow = open ? 'hidden' : ''"
     x-init="$watch('$wire.messages.length', () => pending = null)"
     x-on:keydown.escape.window="closeChat()"
     class="ardesk-fade-up" style="animation-delay: 160ms;">

    {{-- Barra do Léo (porta de entrada da conversa) --}}
    <form wire:submit="send" @submit="optimistic(document.getElementById('hub-chat-input')?.value); openChat(); $nextTick(() => document.getElementById('hub-chat-panel-input')?.focus())" class="relative">
        <label for="hub-chat-input" class="sr-only">{{ $this->placeholderHint() }}</label>
        <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2">
            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-9 w-9 rounded-full shrink-0">
        </span>
        {{-- Placeholder que "digita sozinho" as frases do nicho da empresa.
             wire:ignore.self: o Livewire não reescreve o placeholder a cada resposta. --}}
        <input id="hub-chat-input" type="text" wire:model="input" autocomplete="off" wire:ignore.self
               maxlength="{{ config('assistente.hub.max_input_chars') }}"
               placeholder="{{ $this->typingPhrases()[0] }}"
               x-data="{
                   phrases: @js($this->typingPhrases()),
                   wait(ms) { return new Promise(r => setTimeout(r, ms)); },
                   busy() { return document.activeElement === $el || $el.value !== ''; },
                   async init() {
                       if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                       let i = 0;
                       await this.wait(900);
                       while ($el.isConnected) {
                           if (this.busy()) { $el.placeholder = 'Escreva sua pergunta…'; await this.wait(500); continue; }
                           const phrase = this.phrases[i % this.phrases.length];
                           let stopped = false;
                           for (let k = 1; k <= phrase.length; k++) {
                               if (this.busy()) { stopped = true; break; }
                               $el.placeholder = phrase.slice(0, k) + '|';
                               await this.wait(42 + Math.random() * 40);
                           }
                           if (stopped) continue;
                           $el.placeholder = phrase;
                           await this.wait(2200);
                           for (let k = phrase.length; k >= 0 && ! this.busy(); k--) {
                               $el.placeholder = phrase.slice(0, k) + (k ? '|' : '');
                               await this.wait(18);
                           }
                           await this.wait(350);
                           i++;
                       }
                   },
               }"
               class="w-full rounded-full bg-transparent pl-14 pr-14 py-4 text-[16px] font-medium placeholder:font-normal placeholder:opacity-60 focus:outline-none transition shadow-lg shadow-black/10"
               style="color: {{ $fg }}; background-color: color-mix(in srgb, {{ $fg }} 6%, transparent); {{ $ring }}">
        <button type="submit" aria-label="Perguntar ao Léo"
                class="absolute right-2 top-1/2 -translate-y-1/2 flex h-10 w-10 items-center justify-center rounded-full transition hover:brightness-110 active:scale-95"
                style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};">
            @include('livewire.portal._lux-icon', ['i' => 'arrow', 'c' => 'h-[18px] w-[18px]'])
        </button>
    </form>

    {{-- Celular: sugestões numa linha só, arrastando pro lado (borda direita esmaece pra indicar que tem mais).
         Computador: tem espaço, então quebram em linhas -- nada cortado na borda. --}}
    <div class="flex gap-2 mt-3 -mx-5 px-5 overflow-x-auto snap-x [mask-image:linear-gradient(to_right,#000_85%,transparent)] [-webkit-mask-image:linear-gradient(to_right,#000_85%,transparent)] lg:mx-0 lg:px-0 lg:flex-wrap lg:overflow-visible lg:[mask-image:none] lg:[-webkit-mask-image:none] lg:[&>*:nth-child(n+7)]:hidden" style="scroll-padding-inline: 1.25rem; scrollbar-width: none;">
        @if ($hasConversation)
            <button type="button" @click="openChat(); $nextTick(() => document.getElementById('hub-chat-panel-input')?.focus())"
                    class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[12.5px] font-bold transition hover:brightness-110"
                    style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};">
                @include('livewire.portal._lux-icon', ['i' => 'chat', 'c' => 'h-4 w-4'])
                Continuar conversa
            </button>
        @else
            @foreach ($capabilities as $option)
                <button type="button" wire:click="ask(@js($option['prompt']))" @click="optimistic(@js($option['prompt']))" @click="openChat()"
                        class="shrink-0 snap-start whitespace-nowrap inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[12.5px] font-semibold transition hover:brightness-105 active:scale-95" style="background-color: color-mix(in srgb, {{ $fg }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $fg }} 12%, transparent);">
                    <span style="color: {{ $theme['button'] }};">@include('livewire.portal._lux-icon', ['i' => $option['icon'], 'c' => 'h-4 w-4'])</span>
                    {{ $option['label'] }}
                </button>
            @endforeach
        @endif
        @if (! $customer && $this->hasCustomerArea())
            <button type="button" wire:click="identify" @click="openChat(); $nextTick(() => document.getElementById('hub-chat-panel-input')?.focus())"
                    class="shrink-0 snap-start whitespace-nowrap inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[12.5px] font-semibold transition hover:brightness-105 active:scale-95" style="background-color: color-mix(in srgb, {{ $fg }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $fg }} 12%, transparent);">
                <span style="color: {{ $theme['button'] }};">@include('livewire.portal._lux-icon', ['i' => 'lock', 'c' => 'h-4 w-4'])</span>
                Já sou cliente
            </button>
        @endif
    </div>

    {{-- Janela da conversa: tela cheia no celular, janela no computador.
         Teleportada pro <body> -- dentro do Hub, a animação de entrada (transform)
         faria o "fixed" ficar preso à página em vez de cobrir a tela. --}}
    @teleport('body')
    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-6" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex sm:items-center sm:justify-center sm:p-6" style="background-color: rgba(0,0,0,0.45);"
         :style="{ top: vv ? vv.top + 'px' : '', height: vv ? vv.h + 'px' : '', bottom: vv ? 'auto' : '' }"
         @click.self="closeChat()">
        <div class="relative flex flex-col w-full h-full sm:h-[80vh] sm:max-w-lg sm:rounded-3xl overflow-hidden shadow-2xl"
             style="background-color: {{ $theme['background'] }}; color: {{ $fg }};"
             role="dialog" aria-modal="true" aria-label="Conversa com {{ $tenant->name }}">

            {{-- Cabeçalho --}}
            <div class="flex items-center gap-3 px-4 py-3 shrink-0" style="padding-top: max(0.75rem, env(safe-area-inset-top)); border-bottom: 1px solid color-mix(in srgb, {{ $fg }} 10%, transparent);">
                <button type="button" @click="closeChat()" @touchend.prevent="closeChat()" aria-label="Voltar para a página"
                        class="-ml-2 flex h-11 items-center gap-0.5 rounded-full pl-1.5 pr-2.5 text-[13px] font-semibold opacity-80 hover:opacity-100 active:opacity-60 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                    Voltar
                </button>
                <span class="relative shrink-0">
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-10 w-10 rounded-full shrink-0">
                    <span class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full bg-emerald-500" style="box-shadow: 0 0 0 2px {{ $theme['background'] }};"></span>
                </span>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-semibold truncate">Léo <span class="font-normal opacity-60">· {{ $tenant->name }}</span></div>
                    <div class="text-[11px] opacity-60 truncate">
                        @if ($customer) <span class="inline-flex items-center gap-1">@include('livewire.portal._lux-icon', ['i' => 'lock', 'c' => 'h-3 w-3']) Falando com {{ strtok(trim($customer->name), ' ') }}</span> @else <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Assistente virtual · online</span> @endif
                    </div>
                </div>
                <button type="button" @click="$dispatch('open-report', { flag: null })" aria-label="Relatar um problema" title="Relatar um problema"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full opacity-60 transition hover:opacity-100"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" /></svg></button>
                <button type="button" wire:click="clear" wire:confirm="Começar uma conversa nova?" class="text-[11.5px] underline opacity-60 hover:opacity-100 shrink-0">Nova conversa</button>
            </div>

            {{-- Mensagens --}}
            <div class="flex-1 overflow-y-auto px-4 py-4 space-y-3"
                 x-effect="open; pending; $wire.messages.length; $wire.waiting; $nextTick(() => $el.scrollTo({ top: $el.scrollHeight }))"
                 @hub-chat-viewport.window="$el.scrollTo({ top: $el.scrollHeight })"
                 x-on:leo-scroll="$nextTick(() => $el.scrollTo({ top: $el.scrollHeight, behavior: 'smooth' }))"
                 aria-live="polite">
                <div class="flex items-start gap-2">
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 mt-0.5 rounded-full shrink-0">
                    <div class="max-w-[85%] rounded-2xl rounded-tl-md px-3.5 py-2.5 text-[14px] leading-relaxed" style="{{ $bubble }}">
                        Olá! Sou o <strong class="font-semibold">Léo</strong>, assistente virtual da {{ $tenant->name }}.
                        É só me escrever o que você precisa que eu resolvo por aqui mesmo. Por exemplo:
                    </div>
                </div>
                @if ($capabilities)
                    <div class="flex flex-wrap gap-2 pl-9">
                        @foreach ($capabilities as $option)
                            <button type="button" wire:click="ask(@js($option['prompt']))" @click="optimistic(@js($option['prompt']))" @disabled($waiting)
                                    class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-[13px] font-semibold text-left transition hover:brightness-110 disabled:opacity-50" style="{{ $bubble }} {{ $ring }}">
                                <span style="color: {{ $theme['button'] }};">@include('livewire.portal._lux-icon', ['i' => $option['icon'], 'c' => 'h-4 w-4'])</span>
                                {{ $option['label'] }}
                            </button>
                        @endforeach
                    </div>
                @endif

                @foreach ($messages as $message)
                    @if ($message['role'] === 'divider')
                        <div class="flex items-center gap-3 py-1 text-[11px] uppercase tracking-wide opacity-50" wire:key="hc-{{ $loop->index }}">
                            <span class="h-px flex-1" style="background-color: color-mix(in srgb, {{ $fg }} 20%, transparent);"></span>
                            {{ $message['text'] }}
                            <span class="h-px flex-1" style="background-color: color-mix(in srgb, {{ $fg }} 20%, transparent);"></span>
                        </div>
                    @elseif ($message['role'] === 'user')
                        <div class="flex justify-end {{ ($message['history'] ?? false) ? 'opacity-60' : '' }}" wire:key="hc-{{ $loop->index }}">
                            <div class="max-w-[85%] rounded-2xl rounded-tr-md px-3.5 py-2.5 text-[14px] leading-relaxed" style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};">
                                {{ $message['text'] }}
                            </div>
                        </div>
                    @else
                        @php
                            // Respostas com dado do cliente: calculadas agora, do banco, só se
                            // ele ainda está identificado (cartões antigos 'card' = formato anterior).
                            $call = $message['answer'] ?? match ($message['card'] ?? null) {
                                'invoices' => ['fn' => 'cobrancas_em_aberto', 'args' => []],
                                'contract' => ['fn' => 'contrato', 'args' => []],
                                default => null,
                            };
                            $answer = $call ? $this->answerFor($call) : null;
                            $view = $this->present($answer['text'] ?? $message['text']);
                            $parts = $view['html'] !== '' ? \App\Support\ChatText::chunks($view['html']) : [];
                            $fresh = $loop->last && ! ($message['history'] ?? false);
                        @endphp
                        <div class="flex items-start gap-2 {{ ($message['history'] ?? false) ? 'opacity-60' : '' }}" wire:key="hc-{{ $loop->index }}">
                        <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 mt-0.5 rounded-full shrink-0">
                        <div class="flex flex-col items-start gap-2 flex-1 min-w-0" x-data="leoTyping(@js($parts ? \App\Support\ChatText::lengths($parts) : [0]), {{ $fresh ? 'true' : 'false' }})">
                            @if ($call && ! $answer)
                                <div class="max-w-[85%] rounded-2xl px-3.5 py-2.5 text-[13px] opacity-70" style="{{ $bubble }}">Por segurança isso ficou oculto. Pergunte de novo que eu confirmo seus dados.</div>
                            @else
                                @foreach ($parts as $part)
                                    <div x-show="shown > {{ $loop->index }}" x-transition.opacity.duration.200ms class="max-w-[85%] rounded-2xl rounded-tl-md px-3.5 py-2.5 text-[14px] leading-relaxed [&_strong]:font-semibold" style="{{ $bubble }}">
                                        {!! $part !!}
                                    </div>
                                @endforeach
                            @endif
                            <div x-show="typing" x-cloak class="rounded-2xl rounded-tl-md px-4 py-3 flex items-center gap-1" style="{{ $bubble }}" aria-label="Digitando">
                                <span class="h-1.5 w-1.5 rounded-full animate-bounce" style="background-color: {{ $fg }}; opacity: .5;"></span>
                                <span class="h-1.5 w-1.5 rounded-full animate-bounce" style="background-color: {{ $fg }}; opacity: .5; animation-delay: 120ms;"></span>
                                <span class="h-1.5 w-1.5 rounded-full animate-bounce" style="background-color: {{ $fg }}; opacity: .5; animation-delay: 240ms;"></span>
                            </div>
                            <div x-show="done" class="contents">

                            @if (! empty($answer['rows']))
                                <div class="w-full max-w-[92%] space-y-2">
                                    @foreach ($answer['rows'] as $row)
                                        @php($tag = isset($row['url']) ? 'a' : 'div')
                                        <{{ $tag }} @if (isset($row['url'])) href="{{ $row['url'] }}" target="_blank" rel="noopener" @endif
                                            class="flex items-center justify-between gap-3 rounded-2xl px-3.5 py-3 transition {{ isset($row['url']) ? 'hover:brightness-110' : '' }}" style="{{ $bubble }} {{ $ring }}">
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold">{{ $row['title'] }}</div>
                                                @if (! empty($row['detail']))<div class="text-[11.5px] opacity-60 truncate">{{ $row['detail'] }}</div>@endif
                                            </div>
                                            @if (! empty($row['badge']))
                                                <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ ['green' => 'bg-emerald-500 text-white', 'red' => 'bg-red-500 text-white', 'amber' => 'bg-amber-400 text-black'][$row['tone'] ?? 'amber'] }}">{{ $row['badge'] }}</span>
                                            @endif
                                        </{{ $tag }}>
                                    @endforeach
                                </div>
                            @endif

                            @if (isset($message['booking']) && ! ($message['history'] ?? false))
                                @include('livewire.portal._chat-booking', ['index' => $loop->index, 'state' => $message['booking']])
                            @endif

                            @if ($view['html'] !== '' && ! ($message['history'] ?? false))
                                <button type="button" @click="$dispatch('open-report', { flag: {{ $loop->index }} })" class="-mt-1 px-1 text-[11px] font-medium opacity-45 transition hover:opacity-90">Resposta errada?</button>
                            @endif

                            @if ($view['actions'] && ! ($message['history'] ?? false))
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($view['actions'] as $action)
                                        {{-- Página do próprio site abre na mesma aba (senão o "voltar" de lá não tem pra onde ir); WhatsApp/mapa abrem fora. --}}
                                        <a href="{{ $action['url'] }}" @if (parse_url($action['url'], PHP_URL_HOST) !== request()->getHost()) target="_blank" rel="noopener" @endif
                                           class="rounded-full px-3.5 py-1.5 text-[12.5px] font-semibold transition hover:brightness-110" style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};">
                                            {{ $action['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                            </div>
                        </div>
                        </div>
                    @endif
                @endforeach

                <div wire:ignore>
                    <template x-if="pending">
                        <div class="space-y-3">
                            <div class="flex justify-end">
                                <div class="max-w-[85%] rounded-2xl rounded-tr-md px-3.5 py-2.5 text-[14px] leading-relaxed" style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};" x-text="pending"></div>
                            </div>
                            <div class="flex items-start gap-2">
                                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full shrink-0">
                                <div class="rounded-2xl rounded-tl-md px-4 py-3 flex items-center gap-1" style="{{ $bubble }}" aria-label="Digitando">
                                    <span class="h-1.5 w-1.5 rounded-full animate-bounce" style="background-color: {{ $fg }}; opacity: .5;"></span>
                                    <span class="h-1.5 w-1.5 rounded-full animate-bounce" style="background-color: {{ $fg }}; opacity: .5; animation-delay: 120ms;"></span>
                                    <span class="h-1.5 w-1.5 rounded-full animate-bounce" style="background-color: {{ $fg }}; opacity: .5; animation-delay: 240ms;"></span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                @if ($waiting)
                    <div class="flex items-start gap-2" wire:key="hc-typing">
                        <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full shrink-0">
                        <div class="rounded-2xl rounded-tl-md px-4 py-3 flex items-center gap-1" style="{{ $bubble }}" aria-label="Digitando">
                            @foreach ([0, 120, 240] as $delay)
                                <span class="h-1.5 w-1.5 rounded-full animate-bounce" style="background-color: {{ $fg }}; opacity: .5; animation-delay: {{ $delay }}ms;"></span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Caixa de digitar: sempre embaixo --}}
            <div class="shrink-0 px-3 pt-2.5" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom)); border-top: 1px solid color-mix(in srgb, {{ $fg }} 10%, transparent);">
                @if ($capabilities && $hasConversation && $verifyStep === '' && ! $this->limitReached())
                    {{-- Atalhos sempre à mão, sem ocupar a conversa --}}
                    <div class="flex gap-2 overflow-x-auto pb-2.5 -mx-3 px-3" style="scrollbar-width: none;" x-show="! vv || vv.h > 560">
                        @foreach ($capabilities as $option)
                            <button type="button" wire:click="ask(@js($option['prompt']))" @click="optimistic(@js($option['prompt']))" @disabled($waiting)
                                    class="shrink-0 inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[12px] font-medium opacity-80 hover:opacity-100 transition disabled:opacity-40" style="{{ $ring }}">
                                <span style="color: {{ $theme['button'] }};">@include('livewire.portal._lux-icon', ['i' => $option['icon'], 'c' => 'h-3.5 w-3.5'])</span>
                                {{ $option['label'] }}
                            </button>
                        @endforeach
                    </div>
                @endif
                @if ($this->limitReached())
                    <div class="py-2 text-[13px] text-center opacity-70">Pra continuar, toque em “Nova conversa” ou fale com a gente pelo WhatsApp.</div>
                @else
                    {{-- Ao enviar, o campo recebe o foco no mesmo toque (não depois): é o
                         único jeito que o iPhone aceita pra manter o teclado aberto entre uma
                         mensagem e outra. Nada de segurar o toque do botão nem soltar o foco do
                         campo -- isso travava a digitação no iPhone. --}}
                    <form wire:submit="send" x-on:submit="optimistic($refs.chatInput.value); $refs.chatInput.value = ''; $refs.chatInput.focus()" class="flex items-center gap-2">
                        <label for="hub-chat-panel-input" class="sr-only">Sua mensagem</label>
                        <input id="hub-chat-panel-input" x-ref="chatInput" type="text" wire:model="input" autocomplete="off" enterkeyhint="send"
                               @if ($verifyStep !== '') inputmode="numeric" @endif
                               maxlength="{{ config('assistente.hub.max_input_chars') }}" placeholder="{{ $placeholder }}"
                               class="flex-1 min-w-0 rounded-full px-4 py-3 text-[16px] bg-transparent placeholder:opacity-50 focus:outline-none"
                               style="color: {{ $fg }}; {{ $ring }}">
                        <button type="submit" @disabled($waiting) aria-label="Enviar"
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full transition hover:brightness-110 disabled:opacity-50" style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" /></svg>
                        </button>
                    </form>
                    <p class="mt-1.5 flex items-center justify-center gap-1 text-[10.5px] opacity-50">
                        @include('livewire.portal._lux-icon', ['i' => 'lock', 'c' => 'h-3 w-3'])
                        Conversa segura · seus dados são conferidos com proteção da LGPD
                    </p>
                @endif
            </div>
        </div>
    </div>
    @endteleport

    @include('livewire._report-problem', ['accent' => $theme['button'], 'accentText' => $theme['text'], 'askContact' => true])
</div>
