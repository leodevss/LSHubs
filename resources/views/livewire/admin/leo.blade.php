<div class="max-w-2xl mx-auto flex flex-col h-[calc(100dvh-7.5rem)] lg:h-[calc(100dvh-4rem)]"
     x-data="{
        installPrompt: null,
        installed: window.matchMedia('(display-mode: standalone)').matches,
        ios: /iphone|ipad|ipod/i.test(navigator.userAgent),
        showIosHelp: false,
        report: { open: false, flag: null, text: '', chat: true, sending: false },
        openReport(flag = null) { this.report = { open: true, flag: flag, text: '', chat: true, sending: false }; },
        async sendReport() { this.report.sending = true; await $wire.reportProblem(this.report.text, this.report.flag, this.report.chat); this.report.sending = false; },
        fit() {
            // Celular: a conversa ocupa só o que sobra acima do teclado.
            const v = window.visualViewport;
            if (! v || window.innerWidth >= 1024) { $el.style.height = ''; return; }
            const top = $el.getBoundingClientRect().top;
            $el.style.height = Math.max(260, Math.round(v.height - Math.max(top, 0) - 8)) + 'px';
            $refs.thread?.scrollTo({ top: $refs.thread.scrollHeight });
        },
        init() {
            this.fit();
            window.visualViewport?.addEventListener('resize', () => this.fit());
            window.addEventListener('resize', () => this.fit());
            $el.querySelector('#leo-input')?.addEventListener('focus', () => setTimeout(() => { window.scrollTo({ top: 0 }); this.fit(); }, 300));
            if ($wire.waiting) { $wire.reply(); }
            if ('serviceWorker' in navigator) { navigator.serviceWorker.register('/leo-sw.js', { scope: '/admin/' }).catch(() => {}); }
            window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); this.installPrompt = e; });
        },
        async install() {
            if (this.installPrompt) { this.installPrompt.prompt(); await this.installPrompt.userChoice; this.installPrompt = null; return; }
            this.showIosHelp = true;
        },
     }"
     x-on:report-sent.window="report.open = false">

    {{-- Cabeçalho --}}
    <div class="flex items-center gap-3 pb-4">
        <span class="relative shrink-0">
            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-14 w-14 shadow-md rounded-full shrink-0 ring-2 ring-white">
            <span class="absolute bottom-0 right-0 h-3 w-3 rounded-full bg-emerald-500 ring-2 ring-[#f8f7f4]"></span>
        </span>
        <div class="flex-1 min-w-0">
            <h1 class="text-lg font-semibold tracking-tight leading-tight">Léo</h1>
            <p class="text-xs text-slate-500">Peça por mensagem — eu consulto e faço no sistema pra você.</p>
        </div>
        <button type="button" x-show="!installed && (installPrompt || ios)" x-cloak @click="install()"
                class="shrink-0 rounded-xl bg-[#1f9e6b] text-white text-xs font-medium px-3 py-2 hover:bg-[#188a5e] transition">
            Instalar no celular
        </button>
        <button type="button" @click="openReport()" title="Relatar um problema pra equipe do LSHubs"
                class="flex shrink-0 items-center gap-1 rounded-xl px-2.5 py-2 text-xs font-semibold text-slate-500 ring-1 ring-slate-200 transition hover:bg-red-50 hover:text-red-600 hover:ring-red-200">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" /></svg>
            <span class="hidden sm:inline">Relatar problema</span>
        </button>
        @if ($messages)
            <button type="button" wire:click="clear" class="shrink-0 text-xs text-slate-500 hover:text-slate-800 underline">Limpar</button>
        @endif
    </div>

    <div x-show="showIosHelp" x-cloak class="mb-3 rounded-2xl bg-emerald-50 ring-1 ring-emerald-200 p-3.5 text-xs text-emerald-900">
        No iPhone: toque em <strong>Compartilhar</strong> (o quadrado com a seta) e depois em <strong>“Adicionar à Tela de Início”</strong>. O Léo vira um ícone, como um app.
        <button type="button" @click="showIosHelp = false" class="underline ml-1">ok</button>
    </div>

    {{-- Conversa --}}
    <div x-ref="thread" class="flex-1 overflow-y-auto rounded-3xl bg-white ring-1 ring-slate-200 p-4 space-y-3"
         x-effect="$wire.messages.length; $wire.waiting; $nextTick(() => $el.scrollTo({ top: $el.scrollHeight, behavior: 'smooth' }))"
         x-on:leo-scroll="$nextTick(() => $el.scrollTo({ top: $el.scrollHeight, behavior: 'smooth' }))"
         aria-live="polite">

        <div class="flex items-start gap-2">
            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-8 w-8 mt-0.5 rounded-full shrink-0">
            <div class="max-w-[85%] rounded-2xl rounded-tl-md bg-slate-100 px-3.5 py-2.5 text-sm leading-relaxed">
                Olá{{ auth('admin')->user()?->name ? ', '.strtok(trim(auth('admin')->user()->name), ' ') : '' }}! Sou o Léo. Em vez de procurar nas telas, é só me dizer o que você precisa — eu consulto, cadastro, cobro e configuro pra você. Por exemplo: <em>“quem não pagou esse mês?”</em>, <em>“cobra o João em 150 pra dia 20”</em> ou <em>“conecta meu WhatsApp”</em>.
            </div>
        </div>

        @foreach ($messages as $index => $message)
            @if ($message['role'] === 'user')
                <div class="flex justify-end" wire:key="leo-{{ $index }}">
                    <div class="max-w-[85%] rounded-2xl rounded-tr-md bg-[#1f9e6b] text-white px-3.5 py-2.5 text-sm leading-relaxed">{{ $message['text'] }}</div>
                </div>
            @else
                @php($card = $message['card'] ?? null)
                <div class="flex items-start gap-2" wire:key="leo-{{ $index }}">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-8 w-8 mt-0.5 rounded-full shrink-0">
                <div class="flex flex-col items-start gap-2 flex-1 min-w-0"
                     x-data="leoTyping(@js($message['text'] !== '' ? \App\Support\ChatText::lengths(\App\Support\ChatText::chunks($this->format($message['text']))) : [0]), {{ $loop->last ? 'true' : 'false' }})">
                    @if ($message['text'] !== '')
                        @foreach (\App\Support\ChatText::chunks($this->format($message['text'])) as $part)
                            <div x-show="shown > {{ $loop->index }}" x-transition.opacity.duration.200ms class="max-w-[85%] rounded-2xl rounded-tl-md bg-slate-100 px-3.5 py-2.5 text-sm leading-relaxed">{!! $part !!}</div>
                        @endforeach
                    @endif
                    <div x-show="typing" x-cloak class="rounded-2xl rounded-tl-md bg-slate-100 px-4 py-3 flex items-center gap-1" aria-label="Digitando">
                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400 animate-bounce"></span>
                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 120ms;"></span>
                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 240ms;"></span>
                    </div>
                    <div x-show="done" class="contents">

                    @switch($card['type'] ?? null)
                        @case('overdue')
                            @php($invoices = $this->overdueInvoices($card['period']))
                            @php($eligibleIds = $this->serasaEligible($invoices)->pluck('id')->all())
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 divide-y divide-slate-100 overflow-hidden">
                                @foreach ($invoices->take(15) as $invoice)
                                    @php($days = (int) $invoice->due_date->diffInDays(now()))
                                    <a href="{{ route('admin.customers.show', $invoice->customer_id) }}" class="flex items-center justify-between gap-3 px-3.5 py-2.5 hover:bg-slate-50 transition">
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium truncate">{{ $invoice->customer?->name ?? '—' }}</div>
                                            <div class="text-[11.5px] text-slate-500">Venceu {{ $invoice->due_date->format('d/m') }} · {{ $days }} dia(s)
                                                @if (in_array($invoice->id, $eligibleIds)) · <span class="text-red-600 font-medium">apto Serasa</span>@endif
                                            </div>
                                        </div>
                                        <span class="shrink-0 text-sm font-semibold {{ $days >= 30 ? 'text-red-600' : 'text-amber-600' }}">R$ {{ number_format((float) $invoice->amount, 2, ',', '.') }}</span>
                                    </a>
                                @endforeach
                                @if ($invoices->count() > 15)
                                    <a href="{{ route('admin.invoices.index') }}" class="block px-3.5 py-2 text-xs text-slate-500 hover:bg-slate-50">+ {{ $invoices->count() - 15 }} cobrança(s) — ver todas</a>
                                @endif
                            </div>
                            @if (empty($card['done']))
                                <div class="flex flex-wrap gap-2">
                                    @if ($eligibleIds)
                                        <button type="button" wire:click="confirmSerasa({{ $index }})" wire:loading.attr="disabled"
                                                wire:confirm="Enviar {{ count($eligibleIds) }} cobrança(s) para negativação no Serasa? O Asaas avisa o cliente antes."
                                                class="rounded-full bg-red-600 text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-red-700 transition disabled:opacity-50">
                                            Sim, negativar {{ count($eligibleIds) }} no Serasa
                                        </button>
                                    @endif
                                    <button type="button" wire:click="confirmReminders({{ $index }})" wire:loading.attr="disabled"
                                            wire:confirm="Mandar lembrete no WhatsApp para os clientes atrasados?"
                                            class="rounded-full bg-[#1f9e6b] text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-[#188a5e] transition disabled:opacity-50">
                                        Mandar lembrete no WhatsApp
                                    </button>
                                    <button type="button" wire:click="dismiss({{ $index }})" class="rounded-full ring-1 ring-slate-200 px-3.5 py-1.5 text-xs hover:bg-slate-50">Agora não</button>
                                </div>
                            @endif
                            @break

                        @case('summary')
                            <div class="w-full grid grid-cols-3 gap-2">
                                @foreach ($card['rows'] as $row)
                                    <div class="rounded-2xl ring-1 ring-slate-200 px-3 py-2.5">
                                        <div class="text-[11px] text-slate-500">{{ $row['label'] }}</div>
                                        <div class="text-sm font-semibold {{ ['green' => 'text-emerald-700', 'red' => 'text-red-600'][$row['tone']] ?? '' }}">{{ $row['value'] }}</div>
                                    </div>
                                @endforeach
                            </div>
                            @break

                        @case('agenda')
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 divide-y divide-slate-100">
                                @foreach (! empty($card['until']) ? $this->appointmentsBetween($card['date'], $card['until']) : $this->appointmentsOn($card['date']) as $appointment)
                                    @if (! empty($card['until']) && ($loop->first || ! $appointment->starts_at->isSameDay($prevStart)))
                                        <div class="bg-slate-50 px-3.5 py-1.5 text-[11.5px] font-bold uppercase tracking-wide text-slate-500">{{ ucfirst($appointment->starts_at->locale('pt_BR')->isoFormat('dddd, D/MM')) }}</div>
                                    @endif
                                    @php($prevStart = $appointment->starts_at)
                                    <div class="flex items-center gap-3 px-3.5 py-2.5">
                                        <span class="text-sm font-semibold tabular-nums w-12">{{ $appointment->starts_at->format('H:i') }}</span>
                                        <div class="min-w-0 text-sm">
                                            <div class="font-medium truncate">{{ $appointment->customer?->name ?? '—' }}</div>
                                            <div class="text-[11.5px] text-slate-500 truncate">{{ $appointment->service?->name }}{{ $appointment->professional ? ' · '.$appointment->professional->name : '' }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @break

                        @case('orders')
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 divide-y divide-slate-100">
                                @foreach ($this->pendingOrders() as $order)
                                    <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-3 px-3.5 py-2.5 hover:bg-slate-50 transition">
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium truncate">#{{ $order->id }} · {{ $order->customer?->name ?? '—' }}</div>
                                            <div class="text-[11.5px] text-slate-500">{{ ['novo' => 'Novo', 'preparando' => 'Preparando', 'pronto' => 'Pronto'][$order->status] ?? $order->status }} · {{ $order->created_at->format('d/m H:i') }}</div>
                                        </div>
                                        <span class="shrink-0 text-sm font-semibold">R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }}</span>
                                    </a>
                                @endforeach
                            </div>
                            @break

                        @case('customer_form')
                            @if (empty($card['done']))
                                <form wire:submit="saveCustomer({{ $index }})" class="w-full rounded-2xl ring-1 ring-slate-200 p-3.5 space-y-2.5">
                                    @foreach (['name' => ['Nome completo', 'text'], 'cpf' => ['CPF', 'text'], 'phone' => ['WhatsApp (opcional)', 'tel'], 'email' => ['E-mail (opcional)', 'email']] as $field => [$label, $type])
                                        <div>
                                            <input type="{{ $type }}" wire:model="newCustomer.{{ $field }}" placeholder="{{ $label }}" @if ($field === 'cpf') inputmode="numeric" @endif
                                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-[16px] sm:text-sm">
                                            @error("newCustomer.{$field}") <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                        </div>
                                    @endforeach
                                    <div class="flex gap-2 pt-1">
                                        <button type="submit" class="rounded-xl bg-[#1f9e6b] text-white px-4 py-2 text-sm font-medium hover:bg-[#188a5e] transition">Cadastrar</button>
                                        <button type="button" wire:click="dismiss({{ $index }})" class="rounded-xl ring-1 ring-slate-200 px-4 py-2 text-sm hover:bg-slate-50">Cancelar</button>
                                    </div>
                                    <p class="text-[10.5px] text-slate-400">Esses dados vão direto pro seu cadastro — não passam pela IA.</p>
                                </form>
                            @endif
                            @break

                        @case('hub_visual')
                            @php($current = $this->currentHubColors())
                            @php($bg = $card['changes']['background'] ?? $current['background'])
                            @php($btn = $card['changes']['button'] ?? $current['button'])
                            <div class="w-full max-w-xs rounded-2xl p-4 text-center ring-1 ring-slate-200" style="background-color: {{ $bg }}; color: {{ \App\Support\HubTheme::contrastTextColor($bg) }};">
                                <div class="text-sm font-semibold">{{ $tenant->name }}</div>
                                <div class="text-xs opacity-70 mb-3">{{ $card['changes']['tagline'] ?? $tenant->hubTagline() }}</div>
                                <div class="rounded-xl py-2 text-xs font-semibold" style="background-color: {{ $btn }}; color: {{ \App\Support\HubTheme::contrastTextColor($btn) }};">Exemplo de botão</div>
                            </div>
                            @foreach (['specialties' => 'Especialidades', 'city' => 'Cidade', 'about' => 'Nossa história'] as $field => $label)
                                @if (! empty($card['changes'][$field]))
                                    <div class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 px-3 py-2 text-xs"><span class="text-slate-500">{{ $label }}:</span> {{ $card['changes'][$field] }}</div>
                                @endif
                            @endforeach
                            @if (empty($card['done']))
                                <div class="flex gap-2">
                                    <button type="button" wire:click="applyHubVisual({{ $index }})" class="rounded-full bg-[#1f9e6b] text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-[#188a5e] transition">Aplicar no Hub</button>
                                    <button type="button" wire:click="dismiss({{ $index }})" class="rounded-full ring-1 ring-slate-200 px-3.5 py-1.5 text-xs hover:bg-slate-50">Deixa como está</button>
                                </div>
                            @endif
                            @break

                        @case('setup')
                            @php($steps = $this->setupSteps())
                            @php($doneCount = collect($steps)->where('done', true)->count())
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 bg-white overflow-hidden">
                                <div class="px-4 pt-3.5 pb-3">
                                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500"><span>Configuração da conta</span><span>{{ $doneCount }} de {{ count($steps) }}</span></div>
                                    <div class="mt-2 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-[#1f9e6b] transition-all duration-700" style="width: {{ count($steps) ? round($doneCount / count($steps) * 100) : 0 }}%;"></div></div>
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @foreach ($steps as $step)
                                        <div class="flex items-center gap-3 px-4 py-3">
                                            <span @class(['flex h-7 w-7 shrink-0 items-center justify-center rounded-full', 'bg-emerald-100 text-emerald-700' => $step['done'], 'bg-slate-100 text-slate-400' => ! $step['done']])>
                                                @if ($step['done'])
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                                @else
                                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-300"></span>
                                                @endif
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <div @class(['text-sm font-semibold', 'text-slate-400 line-through' => $step['done']])>{{ $step['label'] }}</div>
                                                @unless ($step['done'])<div class="text-[11.5px] text-slate-500">{{ $step['description'] }}</div>@endunless
                                            </div>
                                            @unless ($step['done'])
                                                @if ($step['leo'])
                                                    <button type="button" wire:click="setupStep('{{ $step['key'] }}')" class="shrink-0 rounded-full bg-[#1f9e6b] text-white px-3 py-1.5 text-xs font-bold hover:bg-[#188a5e] transition">Fazer agora</button>
                                                @else
                                                    <a href="{{ route($step['route']) }}" wire:navigate class="shrink-0 rounded-full ring-1 ring-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">Abrir</a>
                                                @endif
                                            @endunless
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            @break

                        @case('setup_whatsapp')
                            @if (empty($card['done']))
                                <div class="w-full rounded-2xl ring-1 ring-slate-200 bg-white p-4 text-center" @if ($whatsappState === 'connecting') wire:poll.4s="refreshWhatsapp" @endif>
                                    @if ($whatsappState === 'open')
                                        <div class="text-sm font-semibold text-emerald-700">WhatsApp conectado.</div>
                                    @elseif ($whatsappState === 'connecting' && $whatsappQr)
                                        <img src="{{ $whatsappQr }}" alt="QR code do WhatsApp" class="mx-auto h-56 w-56 rounded-xl ring-1 ring-slate-200">
                                        <p class="mt-3 text-xs text-slate-500">O código se renova sozinho. Assim que você escanear, eu aviso aqui.</p>
                                    @elseif ($whatsappState === 'error')
                                        <p class="text-sm text-red-600">Não consegui falar com o servidor do WhatsApp agora. Tenta de novo em instantes.</p>
                                        <button type="button" wire:click="connectWhatsapp" class="mt-3 rounded-full bg-[#1f9e6b] text-white px-4 py-2 text-xs font-bold">Tentar de novo</button>
                                    @else
                                        <button type="button" wire:click="connectWhatsapp" wire:loading.attr="disabled" class="rounded-full bg-[#1f9e6b] text-white px-5 py-2.5 text-sm font-bold hover:bg-[#188a5e] transition disabled:opacity-50">
                                            <span wire:loading.remove wire:target="connectWhatsapp">Gerar QR code</span>
                                            <span wire:loading wire:target="connectWhatsapp">Gerando...</span>
                                        </button>
                                    @endif
                                </div>
                            @endif
                            @break

                        @case('setup_asaas')
                            @if (empty($card['done']))
                                <form wire:submit="saveAsaas({{ $index }})" class="w-full rounded-2xl ring-1 ring-slate-200 bg-white p-4 space-y-3">
                                    <div class="flex rounded-xl bg-slate-100 p-1 text-xs font-bold">
                                        <button type="button" wire:click="$set('asaasEnvironment', 'production')" @class(['flex-1 rounded-lg py-2 transition', 'bg-white shadow-sm text-slate-900' => $asaasEnvironment === 'production', 'text-slate-500' => $asaasEnvironment !== 'production'])>Conta real</button>
                                        <button type="button" wire:click="$set('asaasEnvironment', 'sandbox')" @class(['flex-1 rounded-lg py-2 transition', 'bg-white shadow-sm text-slate-900' => $asaasEnvironment === 'sandbox', 'text-slate-500' => $asaasEnvironment !== 'sandbox'])>Teste (sandbox)</button>
                                    </div>
                                    <div>
                                        <input type="password" wire:model="asaasKey" autocomplete="off" placeholder="Cole aqui a chave de API do Asaas"
                                               class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-[16px] sm:text-sm">
                                        @error('asaasKey') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    @if (! empty($card['result']) && ! $card['result']['ok'])
                                        <p class="text-xs text-red-600">O Asaas recusou essa chave: {{ $card['result']['message'] }}</p>
                                    @endif
                                    <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-[#1f9e6b] text-white py-2.5 text-sm font-bold hover:bg-[#188a5e] transition disabled:opacity-50">
                                        <span wire:loading.remove wire:target="saveAsaas">Salvar e testar</span>
                                        <span wire:loading wire:target="saveAsaas">Testando com o Asaas...</span>
                                    </button>
                                    <p class="text-[10.5px] text-slate-400">A chave fica guardada só no seu sistema — não passa pela IA.</p>
                                </form>
                            @endif
                            @break

                        @case('asaas_webhook')
                            @php($hook = $this->asaasWebhook())
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 bg-white p-4 space-y-3" x-data="{ copied: null }">
                                @foreach (['URL do webhook' => $hook['url'], 'Token de autenticação' => $hook['token']] as $label => $value)
                                    <div>
                                        <div class="text-[11px] font-semibold text-slate-500 mb-1">{{ $label }}</div>
                                        <div class="flex gap-2">
                                            <input type="text" readonly value="{{ $value }}" onclick="this.select()" class="flex-1 min-w-0 rounded-lg bg-slate-50 ring-1 ring-slate-200 px-3 py-2 text-xs text-slate-700">
                                            <button type="button" @click="navigator.clipboard.writeText(@js($value)); copied = @js($label); setTimeout(() => copied = null, 1500)" class="shrink-0 rounded-lg bg-slate-900 text-white px-3 text-xs font-bold" x-text="copied === @js($label) ? 'Copiado' : 'Copiar'">Copiar</button>
                                        </div>
                                    </div>
                                @endforeach
                                <p class="text-[11.5px] text-slate-500">No Asaas: Integrações → Webhooks → Adicionar. Marque os eventos de <strong>cobrança</strong>.</p>
                            </div>
                            @break

                        @case('profile')
                            @php($pc = \App\Models\Customer::query()->find($card['id']))
                            @if ($pc)
                                @php($pcWa = preg_replace('/\D/', '', (string) $pc->phone))
                                <div class="flex w-full flex-wrap gap-2">
                                    <a href="{{ route('admin.customers.show', $pc) }}" wire:navigate class="rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 transition">Abrir ficha</a>
                                    @if ($card['canResend'] ?? false)
                                        <button type="button" wire:click="profileAction({{ $index }}, 'resend')" class="rounded-full bg-[#1f9e6b] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#188a5e] transition">Mandar 2ª via no WhatsApp</button>
                                    @endif
                                    @if ($pcWa)
                                        <a href="https://wa.me/{{ strlen($pcWa) <= 11 ? '55'.$pcWa : $pcWa }}" target="_blank" rel="noopener" class="rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 transition">Conversar no WhatsApp</a>
                                    @endif
                                </div>
                            @endif
                            @break

                        @case('pick_profile')
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 divide-y divide-slate-100">
                                @foreach ($this->customersByIds($card['candidates']) as $c)
                                    <button type="button" wire:click="pickProfile({{ $index }}, {{ $c->id }})" class="flex w-full items-center justify-between gap-3 px-3.5 py-2.5 text-left hover:bg-slate-50 transition">
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-medium">{{ $c->name }} @unless ($c->active)<span class="text-[11px] text-slate-400">(inativo)</span>@endunless</span>
                                            <span class="block truncate text-[11.5px] text-slate-500">{{ $c->formattedCpf() }}{{ $c->phone ? ' · '.$c->phone : '' }}</span>
                                        </span>
                                        <span class="shrink-0 text-xs font-semibold text-[#1f9e6b]">Ver</span>
                                    </button>
                                @endforeach
                            </div>
                            @break

                        @case('customers')
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 divide-y divide-slate-100">
                                @foreach ($this->customersByIds($card['ids']) as $c)
                                    <a href="{{ route('admin.customers.show', $c) }}" class="flex items-center justify-between gap-3 px-3.5 py-2.5 hover:bg-slate-50 transition">
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium truncate">{{ $c->name }} @unless ($c->active)<span class="text-[11px] text-slate-400">(inativo)</span>@endunless</div>
                                            <div class="text-[11.5px] text-slate-500 truncate">{{ $c->phone ?: 'sem telefone' }}{{ $c->email ? ' · '.$c->email : '' }}</div>
                                        </div>
                                        @if ($c->open_invoices_count)
                                            <span class="shrink-0 rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-[11px] font-semibold">{{ $c->open_invoices_count }} em aberto</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                            @break

                        @case('invoice')
                        @case('resend')
                        @case('whatsapp')
                        @case('appointment')
                        @case('appointments_cancel')
                        @case('service_order')
                        @case('customer_update')
                            @php($candidates = $this->customersByIds($card['candidates']))
                            @php($chosen = $candidates->firstWhere('id', $card['selected']))
                            @if (! $chosen && empty($card['done']))
                                <div class="w-full rounded-2xl ring-1 ring-slate-200 divide-y divide-slate-100">
                                    @foreach ($candidates as $c)
                                        <button type="button" wire:click="selectCustomer({{ $index }}, {{ $c->id }})" class="w-full flex items-center justify-between gap-3 px-3.5 py-2.5 text-left hover:bg-slate-50 transition">
                                            <span class="min-w-0">
                                                <span class="block text-sm font-medium truncate">{{ $c->name }}</span>
                                                <span class="block text-[11.5px] text-slate-500 truncate">{{ $c->phone ?: 'sem telefone' }}</span>
                                            </span>
                                            <span class="text-xs text-[#1f9e6b] font-semibold shrink-0">Escolher</span>
                                        </button>
                                    @endforeach
                                </div>
                            @elseif ($chosen)
                                <div class="w-full rounded-2xl ring-1 ring-slate-200 p-3.5 space-y-1.5 text-sm">
                                    <div class="flex justify-between gap-3"><span class="text-slate-500">Cliente</span><span class="font-medium text-right truncate">{{ $chosen->name }}</span></div>
                                    @if ($card['type'] === 'invoice')
                                        <div class="flex justify-between gap-3"><span class="text-slate-500">Valor</span><span class="font-semibold">R$ {{ number_format((float) $card['amount'], 2, ',', '.') }}</span></div>
                                        <div class="flex justify-between gap-3"><span class="text-slate-500">Vencimento</span><span>{{ \Illuminate\Support\Carbon::parse($card['due'])->format('d/m/Y') }}</span></div>
                                        @if ($card['description'])<div class="flex justify-between gap-3"><span class="text-slate-500">Referente a</span><span class="text-right">{{ $card['description'] }}</span></div>@endif
                                        <div class="flex justify-between gap-3"><span class="text-slate-500">Forma</span><span>{{ ['BOLETO' => 'Boleto', 'PIX' => 'PIX', 'UNDEFINED' => 'Cliente escolhe (PIX, boleto ou cartão)'][$card['billing']] ?? $card['billing'] }}</span></div>
                                    @elseif ($card['type'] === 'resend')
                                        <div class="flex justify-between gap-3"><span class="text-slate-500">Cobranças em aberto</span><span class="font-semibold">{{ $chosen->open_invoices_count }}</span></div>
                                        <div class="flex justify-between gap-3"><span class="text-slate-500">WhatsApp</span><span>{{ $chosen->phone ?: 'sem telefone' }}</span></div>
                                    @elseif ($card['type'] === 'whatsapp')
                                        <div class="flex justify-between gap-3"><span class="text-slate-500">WhatsApp</span><span>{{ $chosen->phone ?: 'sem telefone' }}</span></div>
                                        <div class="mt-2 rounded-xl bg-emerald-50 ring-1 ring-emerald-100 px-3 py-2 text-[13px] whitespace-pre-line">{{ $card['message'] }}</div>
                                    @elseif ($card['type'] === 'appointment')
                                        @php($svc = \App\Models\Service::query()->find($card['service_id']))
                                        <div class="flex justify-between gap-3"><span class="text-slate-500">Serviço</span><span class="font-medium text-right">{{ $svc?->name }} · {{ $svc?->duration_minutes }} min</span></div>
                                        @if ($card['slot'])
                                            @php($slotProf = \App\Models\Professional::query()->find($card['slot']['professional_id']))
                                            <div class="flex justify-between gap-3"><span class="text-slate-500">Quando</span><span class="font-semibold">{{ \Illuminate\Support\Carbon::parse($card['slot']['starts_at'])->locale('pt_BR')->isoFormat('ddd, D/MM [às] HH:mm') }}</span></div>
                                            <div class="flex justify-between gap-3"><span class="text-slate-500">Com</span><span>{{ $slotProf?->name }}</span></div>
                                        @endif
                                        @if (! empty($card['options']) && empty($card['done']))
                                            <div class="flex flex-wrap gap-1.5 pt-1">
                                                @foreach ($card['options'] as $o => $opt)
                                                    @php($isPicked = $card['slot'] && $card['slot']['starts_at'] === $opt['starts_at'] && $card['slot']['professional_id'] === $opt['professional_id'])
                                                    <button type="button" wire:click="chooseSlot({{ $index }}, {{ $o }})"
                                                            @class(['rounded-full px-3 py-1.5 text-xs font-bold transition', 'bg-[#1f9e6b] text-white' => $isPicked, 'bg-slate-100 text-slate-700 hover:bg-slate-200' => ! $isPicked])>
                                                        {{ \Illuminate\Support\Carbon::parse($opt['starts_at'])->format('H:i') }}{{ count(array_unique(array_column($card['options'], 'professional_id'))) > 1 ? ' · '.\App\Models\Professional::query()->find($opt['professional_id'])?->name : '' }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    @elseif ($card['type'] === 'appointments_cancel')
                                        @forelse ($this->upcomingAppointments($chosen->id) as $appt)
                                            <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-2">
                                                <span>{{ $appt->starts_at->locale('pt_BR')->isoFormat('ddd, D/MM HH:mm') }} · {{ $appt->service?->name }}</span>
                                                <button type="button" wire:click="cancelAppointment({{ $index }}, {{ $appt->id }})" wire:confirm="Cancelar esse horário?" class="shrink-0 rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-600 hover:bg-red-100">Cancelar</button>
                                            </div>
                                        @empty
                                            <div class="text-slate-500">Esse cliente não tem nenhum horário marcado daqui pra frente.</div>
                                        @endforelse
                                    @elseif ($card['type'] === 'service_order')
                                        <div class="pt-1 text-[13px]">{{ $card['description'] }}</div>
                                        @if ($card['value'])<div class="flex justify-between gap-3"><span class="text-slate-500">Valor</span><span class="font-semibold">R$ {{ number_format((float) $card['value'], 2, ',', '.') }}</span></div>@endif
                                    @elseif ($card['type'] === 'customer_update')
                                        @foreach (['phone' => 'Telefone', 'email' => 'E-mail', 'active' => 'Situação'] as $field => $label)
                                            @if (array_key_exists($field, $card['changes']))
                                                <div class="flex justify-between gap-3"><span class="text-slate-500">{{ $label }}</span>
                                                    <span><span class="text-slate-400 line-through">{{ $field === 'active' ? ($chosen->active ? 'Ativo' : 'Inativo') : ($chosen->{$field} ?: '—') }}</span> → <strong>{{ $field === 'active' ? ($card['changes']['active'] ? 'Ativo' : 'Inativo') : $card['changes'][$field] }}</strong></span></div>
                                            @endif
                                        @endforeach
                                        @if (empty($card['changes']))<div class="text-slate-500">Me diz o que mudar: telefone, e-mail ou se fica ativo.</div>@endif
                                    @endif
                                </div>
                                @if (empty($card['done']) && $card['type'] !== 'appointments_cancel' && ! ($card['type'] === 'appointment' && ! $card['slot']) && ! ($card['type'] === 'customer_update' && empty($card['changes'])))
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" wire:loading.attr="disabled"
                                                wire:click="{{ ['invoice' => 'confirmInvoice', 'resend' => 'confirmResend', 'whatsapp' => 'confirmWhatsapp', 'appointment' => 'confirmAppointment', 'service_order' => 'confirmServiceOrder', 'customer_update' => 'confirmCustomerUpdate'][$card['type']] }}({{ $index }})"
                                                class="rounded-full bg-[#1f9e6b] text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-[#188a5e] transition disabled:opacity-50">
                                            {{ ['invoice' => 'Gerar cobrança', 'resend' => 'Enviar link no WhatsApp', 'whatsapp' => 'Enviar mensagem', 'appointment' => 'Confirmar agendamento', 'service_order' => 'Abrir ordem de serviço', 'customer_update' => 'Salvar alteração'][$card['type']] }}
                                        </button>
                                        <button type="button" wire:click="dismiss({{ $index }})" class="rounded-full ring-1 ring-slate-200 px-3.5 py-1.5 text-xs hover:bg-slate-50">Cancelar</button>
                                    </div>
                                @endif
                            @endif
                            @break

                        @case('product')
                        @case('service')
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 p-3.5 space-y-1.5 text-sm">
                                <div class="flex justify-between gap-3"><span class="text-slate-500">Nome</span><span class="font-medium text-right">{{ $card['name'] }}</span></div>
                                <div class="flex justify-between gap-3"><span class="text-slate-500">Preço</span><span class="font-semibold">{{ $card['price'] !== null ? 'R$ '.number_format((float) $card['price'], 2, ',', '.') : ($card['type'] === 'product' ? 'Sob consulta' : '—') }}</span></div>
                                @if ($card['type'] === 'service')<div class="flex justify-between gap-3"><span class="text-slate-500">Duração</span><span>{{ $card['duration'] }} min</span></div>@endif
                                @if ($card['type'] === 'product' && $card['stock'] !== null)<div class="flex justify-between gap-3"><span class="text-slate-500">Estoque</span><span>{{ $card['stock'] }}</span></div>@endif
                                @if ($card['description'])<div class="pt-1 text-[13px] text-slate-600">{{ $card['description'] }}</div>@endif
                            </div>
                            @if (empty($card['done']))
                                <div class="flex gap-2">
                                    <button type="button" wire:click="{{ $card['type'] === 'product' ? 'confirmProduct' : 'confirmService' }}({{ $index }})" class="rounded-full bg-[#1f9e6b] text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-[#188a5e] transition">Cadastrar</button>
                                    <button type="button" wire:click="dismiss({{ $index }})" class="rounded-full ring-1 ring-slate-200 px-3.5 py-1.5 text-xs hover:bg-slate-50">Cancelar</button>
                                </div>
                            @endif
                            @break

                        @case('order_status')
                            @php($statusLabels = ['novo' => 'Recebido', 'preparando' => 'Preparando', 'pronto' => 'Pronto', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado'])
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 p-3.5 text-sm">
                                Pedido <strong>#{{ $card['order_id'] }}</strong> → <strong>{{ $statusLabels[$card['status']] ?? $card['status'] }}</strong>
                                <div class="text-[11.5px] text-slate-500 mt-1">O cliente recebe um aviso no WhatsApp.{{ $card['status'] === 'cancelado' ? ' O estoque dos itens volta.' : '' }}</div>
                            </div>
                            @if (empty($card['done']))
                                <div class="flex gap-2">
                                    <button type="button" wire:click="confirmOrderStatus({{ $index }})" class="rounded-full bg-[#1f9e6b] text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-[#188a5e] transition">Confirmar</button>
                                    <button type="button" wire:click="dismiss({{ $index }})" class="rounded-full ring-1 ring-slate-200 px-3.5 py-1.5 text-xs hover:bg-slate-50">Cancelar</button>
                                </div>
                            @endif
                            @break

                        @case('so_status')
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 p-3.5 text-sm">
                                OS <strong>nº {{ $card['order_id'] }}</strong> → <strong>{{ ['aberta' => 'Aberta', 'em_andamento' => 'Em andamento', 'concluida' => 'Concluída', 'cancelada' => 'Cancelada'][$card['status']] }}</strong>
                            </div>
                            @if (empty($card['done']))
                                <div class="flex gap-2">
                                    <button type="button" wire:click="confirmServiceOrderStatus({{ $index }})" class="rounded-full bg-[#1f9e6b] text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-[#188a5e] transition">Confirmar</button>
                                    <button type="button" wire:click="dismiss({{ $index }})" class="rounded-full ring-1 ring-slate-200 px-3.5 py-1.5 text-xs hover:bg-slate-50">Cancelar</button>
                                </div>
                            @endif
                            @break

                        @case('quote')
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 p-3.5 text-sm">
                                <div class="font-bold">{{ $card['client'] }}</div>
                                @if ($card['location'])<div class="text-xs text-slate-500">{{ $card['location'] }}</div>@endif
                                <div class="mt-2 divide-y divide-slate-100">
                                    @foreach ($card['items'] as $item)
                                        <div class="flex justify-between gap-3 py-1.5"><span>{{ rtrim(rtrim(number_format($item['quantity'], 2, ',', ''), '0'), ',') }}× {{ $item['description'] }}</span><span class="font-semibold tabular-nums">R$ {{ number_format($item['quantity'] * $item['unit_price'], 2, ',', '.') }}</span></div>
                                    @endforeach
                                </div>
                                <div class="mt-1 flex justify-between border-t border-slate-200 pt-2 font-extrabold"><span>Total</span><span>R$ {{ number_format(collect($card['items'])->sum(fn ($i) => $i['quantity'] * $i['unit_price']), 2, ',', '.') }}</span></div>
                            </div>
                            @if (empty($card['done']))
                                <div class="flex gap-2">
                                    <button type="button" wire:click="confirmQuote({{ $index }})" class="rounded-full bg-[#1f9e6b] text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-[#188a5e] transition">Criar orçamento</button>
                                    <button type="button" wire:click="dismiss({{ $index }})" class="rounded-full ring-1 ring-slate-200 px-3.5 py-1.5 text-xs hover:bg-slate-50">Cancelar</button>
                                </div>
                            @endif
                            @break

                        @case('product_update')
                            @php($prod = \App\Models\Product::query()->find($card['product_id']))
                            <div class="w-full rounded-2xl ring-1 ring-slate-200 p-3.5 text-sm space-y-1.5">
                                <div class="font-bold">{{ $prod?->name }}</div>
                                @if (array_key_exists('price', $card['changes']))<div class="flex justify-between"><span class="text-slate-500">Preço</span><span><span class="text-slate-400 line-through">R$ {{ number_format((float) $prod?->price, 2, ',', '.') }}</span> → <strong>R$ {{ number_format($card['changes']['price'], 2, ',', '.') }}</strong></span></div>@endif
                                @if (array_key_exists('stock_quantity', $card['changes']))<div class="flex justify-between"><span class="text-slate-500">Estoque</span><span><span class="text-slate-400 line-through">{{ $prod?->stock_quantity }}</span> → <strong>{{ $card['changes']['stock_quantity'] }}</strong></span></div>@endif
                                @if (array_key_exists('active', $card['changes']))<div class="flex justify-between"><span class="text-slate-500">No catálogo</span><strong>{{ $card['changes']['active'] ? 'Mostrar' : 'Esconder' }}</strong></div>@endif
                            </div>
                            @if (empty($card['done']))
                                <div class="flex gap-2">
                                    <button type="button" wire:click="confirmProductUpdate({{ $index }})" class="rounded-full bg-[#1f9e6b] text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-[#188a5e] transition">Salvar</button>
                                    <button type="button" wire:click="dismiss({{ $index }})" class="rounded-full ring-1 ring-slate-200 px-3.5 py-1.5 text-xs hover:bg-slate-50">Cancelar</button>
                                </div>
                            @endif
                            @break

                        @case('link')
                            <a href="{{ $card['url'] }}" @if (! str_contains($card['url'], '/admin')) target="_blank" rel="noopener" @else wire:navigate @endif
                               class="rounded-full bg-[#1f9e6b] text-white px-3.5 py-1.5 text-xs font-semibold hover:bg-[#188a5e] transition">{{ $card['label'] }} →</a>
                            @break
                    @endswitch

                    @if (($card['done'] ?? null) === 'cancelled')
                        <span class="text-[11px] text-slate-400">Cancelado.</span>
                    @endif
                    @if ($message['text'] !== '' && ! str_starts_with($message['text'], 'Pronto, avisei a equipe'))
                        <button type="button" @click="openReport({{ $index }})" class="-mt-1 px-1 text-[11px] font-medium text-slate-400 transition hover:text-red-600">Resposta errada?</button>
                    @endif
                    </div>
                </div>
                </div>
            @endif
        @endforeach

        @if ($waiting)
            <div class="flex items-start gap-2" wire:key="leo-typing">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-8 w-8 rounded-full shrink-0">
                <div class="rounded-2xl rounded-tl-md bg-slate-100 px-4 py-3 flex items-center gap-1" aria-label="Pensando">
                    @foreach ([0, 120, 240] as $delay)
                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: {{ $delay }}ms;"></span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Atalhos (não gastam cota da IA) --}}
    <div class="flex gap-2 overflow-x-auto py-3 -mx-1 px-1" style="scrollbar-width: none;">
        @foreach ($this->shortcuts() as $function => $label)
            <button type="button" wire:click="shortcut('{{ $function }}')" @disabled($waiting)
                    class="shrink-0 rounded-full bg-white ring-1 ring-slate-200 px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50 transition disabled:opacity-50">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <form wire:submit="send" class="flex items-center gap-2">
        <label for="leo-input" class="sr-only">Mensagem pro Léo</label>
        <input id="leo-input" type="text" wire:model="input" autocomplete="off" maxlength="{{ config('assistente.leo.max_input_chars') }}"
               placeholder="Peça qualquer coisa ao Léo..." @disabled($waiting)
               class="flex-1 min-w-0 rounded-2xl bg-white ring-1 ring-slate-200 focus:ring-emerald-400/50 focus:outline-none px-4 py-3 text-[16px] sm:text-sm shadow-sm">
        <button type="submit" @disabled($waiting) aria-label="Enviar"
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#1f9e6b] text-white hover:bg-[#188a5e] transition disabled:opacity-50">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" /></svg>
        </button>
    </form>

    {{-- Relatar problema --}}
    <template x-teleport="body">
        <div x-show="report.open" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center bg-black/50 p-0 sm:items-center sm:p-4"
             x-transition.opacity @keydown.escape.window="report.open = false" @click.self="report.open = false">
            <div class="w-full max-w-md rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl" x-show="report.open" x-transition>
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-red-50 text-red-600">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[16px] font-bold text-slate-900" x-text="report.flag !== null ? 'O Léo respondeu errado?' : 'Relatar um problema'"></p>
                        <p class="text-[13px] text-slate-500">A equipe do LSHubs recebe na hora e resolve pra você.</p>
                    </div>
                    <button type="button" @click="report.open = false" class="-m-1 p-1 text-slate-400 hover:text-slate-700" aria-label="Fechar">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <textarea x-model="report.text" rows="4" maxlength="1500"
                          :placeholder="report.flag !== null ? 'O que ele deveria ter respondido? (opcional)' : 'Conta o que aconteceu ou o que não funcionou...'"
                          class="mt-4 w-full resize-none rounded-2xl border-0 bg-slate-50 px-4 py-3 text-[16px] ring-1 ring-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/50 sm:text-sm"></textarea>
                @error('report') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                <label class="mt-3 flex items-start gap-2.5 text-[13px] text-slate-600">
                    <input type="checkbox" x-model="report.chat" class="mt-0.5 rounded">
                    <span>Enviar esta conversa junto, pra gente entender o que aconteceu</span>
                </label>
                <button type="button" @click="sendReport()" :disabled="report.sending || (report.flag === null && report.text.trim() === '')"
                        class="mt-4 w-full rounded-2xl bg-[#1f9e6b] py-3 text-sm font-bold text-white transition hover:bg-[#188a5e] disabled:opacity-50">
                    <span x-show="! report.sending">Enviar pra equipe</span>
                    <span x-show="report.sending" x-cloak>Enviando...</span>
                </button>
            </div>
        </div>
    </template>
</div>
