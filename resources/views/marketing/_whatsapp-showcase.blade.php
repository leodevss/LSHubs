{{--
    "No WhatsApp do seu cliente": as mensagens automáticas de verdade (mesmos
    modelos que o sistema envia -- inclusive o bom dia/boa tarde/boa noite
    pela hora), num celular com cara de WhatsApp. Abas: agendamento,
    cobrança gerada, lembrete e atrasada.
--}}
@php
    $bizName = $realCustomer?->name ?? 'Sua Empresa';
    $bizLogo = $realCustomer?->logoUrl();
    $demo = new \App\Models\Tenant(['name' => $bizName]);
    $host = $realCustomer ? parse_url($realCustomer->publicUrl('portal.hub'), PHP_URL_HOST) : 'suaempresa.lshubs.com';
    $now = now()->setTimezone('America/Sao_Paulo');
    $in2 = now()->addDays(2);
    $in7 = now()->addDays(7);

    $examples = [
        'agendamento' => [
            'label' => 'Agendamento',
            'title' => 'Horário marcado',
            'desc' => 'Na hora em que o cliente agenda (no Hub, pelo Léo ou por você).',
            'msg' => $demo->renderAppointmentConfirmationMessage(['nome' => 'Mariana', 'servico' => 'Limpeza de split', 'profissional' => 'Bruno', 'data' => $in2->format('d/m'), 'hora' => '14:00']),
            'reply' => 'Perfeito, obrigada!',
        ],
        'cobranca' => [
            'label' => 'Cobrança',
            'title' => 'Cobrança gerada',
            'desc' => 'Assim que você gera a cobrança ou a mensalidade do contrato.',
            'msg' => $demo->renderInvoiceGeneratedMessage(['nome' => 'Mariana', 'quantidade' => 1, 'descricao' => 'Mensalidade de '.$in7->locale('pt_BR')->isoFormat('MMMM'), 'valor' => '189,90', 'vencimento' => $in7->format('d/m/Y'), 'link' => 'https://'.$host.'/invoices']),
            'reply' => null,
        ],
        'lembrete' => [
            'label' => 'Lembrete',
            'title' => 'Lembrete de vencimento',
            'desc' => '5 dias antes e no dia do vencimento, com o link pra pagar.',
            'msg' => $demo->renderInvoiceReminderMessage(['nome' => 'Mariana', 'valor' => '189,90', 'quando' => 'vence *hoje*', 'vencimento' => $now->format('d/m/Y'), 'descricao' => 'Mensalidade', 'link' => 'https://'.$host.'/invoices']),
            'reply' => 'Paguei agora no PIX',
        ],
        'atrasada' => [
            'label' => 'Atrasada',
            'title' => 'Cobrança atrasada',
            'desc' => '3 dias depois do vencimento, se ainda não foi paga.',
            'msg' => $demo->renderInvoiceOverdueMessage(['nome' => 'Mariana', 'valor' => '189,90', 'vencimento' => now()->subDays(3)->format('d/m/Y'), 'descricao' => 'Mensalidade', 'link' => 'https://'.$host.'/invoices']),
            'reply' => null,
        ],
    ];

    // Formatação do WhatsApp: *negrito*, link azul, quebras de linha.
    $wa = function (string $text): string {
        $html = e($text);
        $html = preg_replace('/\*(.+?)\*/s', '<strong>$1</strong>', $html);
        $html = preg_replace('#(https?://\S+)#', '<span class="text-[#027eb5] underline decoration-[#027eb5]/40">$1</span>', $html);

        return nl2br($html);
    };
    $time = $now->format('H:i');
@endphp
<section id="whatsapp" class="px-5 py-16 scroll-mt-24" x-data="{ tab: 'agendamento' }">
    <div class="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-[1fr_minmax(0,400px)] lg:gap-16">
        <div class="reveal min-w-0">
            <p class="text-[12px] font-extrabold uppercase tracking-[0.18em] text-emerald-600">No WhatsApp do seu cliente</p>
            <h2 class="mt-3 text-[30px] font-extrabold leading-tight tracking-[-0.03em] sm:text-[40px]">O Léo avisa sozinho. Do jeito certo.</h2>
            <p class="mt-4 max-w-xl text-[16px] leading-relaxed text-slate-500">
                Cada agendamento e cada cobrança gera uma mensagem automática no WhatsApp do cliente: com bom dia, boa tarde ou boa noite, o nome dele e o link pra pagar. Sem você digitar nada.
            </p>

            <div class="mt-7 hidden gap-2.5 sm:grid-cols-2 lg:grid">
                @foreach ($examples as $key => $ex)
                    <button type="button" @click="tab = '{{ $key }}'"
                            class="flex items-start gap-3 rounded-2xl p-4 text-left ring-1 transition"
                            :class="tab === '{{ $key }}' ? 'bg-white ring-emerald-500 shadow-[0_12px_30px_-18px_rgba(5,150,105,0.6)]' : 'bg-white/60 ring-slate-900/[0.06] hover:bg-white'">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl transition"
                              :class="tab === '{{ $key }}' ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-500'">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.45 9.9-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Z" /></svg>
                        </span>
                        <span>
                            <span class="block text-[15px] font-extrabold text-slate-900">{{ $ex['title'] }}</span>
                            <span class="mt-0.5 block text-[13px] leading-snug text-slate-500">{{ $ex['desc'] }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
            <p class="mt-4 hidden text-[13px] text-slate-400 lg:block">Os textos podem ser personalizados no painel. Mensagens só de texto, sem cartão de link, como uma conversa de verdade.</p>
        </div>

        {{-- Celular com o WhatsApp --}}
        <div class="reveal flex min-w-0 w-full flex-col items-center">
            {{-- Celular: abas logo acima do aparelho (no computador ficam os cartões ao lado) --}}
            <div class="mb-5 flex w-full max-w-full gap-2 overflow-x-auto pb-1 lg:hidden" style="scrollbar-width: none;">
                @foreach ($examples as $key => $ex)
                    <button type="button" @click="tab = '{{ $key }}'" class="shrink-0 rounded-full px-4 py-2 text-[13.5px] font-bold ring-1 transition"
                            :class="tab === '{{ $key }}' ? 'bg-emerald-500 text-white ring-emerald-500' : 'bg-white text-slate-700 ring-slate-900/[0.08]'">{{ $ex['label'] }}</button>
                @endforeach
            </div>
            <div class="lp-device w-full max-w-[330px]">
                <div class="lp-screen !bg-[#efeae2]">
                    <div class="lp-status" style="background:#f7f7f7;">
                        <span class="lp-time">{{ $time }}</span>
                        <span class="lp-island"></span>
                        <span class="lp-icons" aria-hidden="true">
                            <svg viewBox="0 0 18 12" fill="currentColor"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5.5" width="3" height="6.5" rx="1"/><rect x="10" y="3" width="3" height="9" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
                            <svg viewBox="0 0 27 12" fill="none"><rect x=".5" y=".5" width="23" height="11" rx="3.2" stroke="currentColor" opacity=".45"/><rect x="2" y="2" width="20" height="8" rx="2" fill="currentColor"/></svg>
                        </span>
                    </div>
                    {{-- Cabeçalho do WhatsApp --}}
                    <div class="flex flex-none items-center gap-2.5 border-b border-black/5 bg-[#f7f7f7] px-3 py-2">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#007aff" stroke-width="2.4" class="h-5 w-5 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                        @if ($bizLogo)
                            <img src="{{ $bizLogo }}" alt="" class="h-9 w-9 shrink-0 rounded-full bg-white object-cover ring-1 ring-black/5">
                        @else
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-[14px] font-bold text-white">{{ mb_substr($bizName, 0, 1) }}</span>
                        @endif
                        <div class="min-w-0 flex-1 leading-tight">
                            <p class="truncate text-[14px] font-semibold text-slate-900">{{ $bizName }}</p>
                            <p class="text-[11.5px] text-slate-500">online</p>
                        </div>
                        <svg viewBox="0 0 24 24" fill="none" stroke="#007aff" stroke-width="1.8" class="h-5 w-5 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                    </div>

                    {{-- Conversa --}}
                    <div class="relative min-h-0 flex-1 overflow-hidden px-2.5 pt-3" style="background-image: radial-gradient(rgba(0,0,0,.035) 1px, transparent 1.2px); background-size: 14px 14px;">
                        <div class="mx-auto mb-3 w-fit rounded-lg bg-white/90 px-2.5 py-1 text-[10.5px] font-semibold text-slate-500 shadow-sm">HOJE</div>
                        @foreach ($examples as $key => $ex)
                            <div x-show="tab === '{{ $key }}'" @if (! $loop->first) x-cloak @endif
                                 x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
                                <div class="relative mr-7 rounded-xl rounded-tl-sm bg-white px-2.5 pb-1.5 pt-2 text-[12.5px] leading-[1.42] text-slate-900 shadow-[0_1px_0.5px_rgba(0,0,0,0.13)]">
                                    {!! $wa($ex['msg']) !!}
                                    <span class="mt-0.5 block text-right text-[10px] text-slate-400">{{ $time }}</span>
                                </div>
                                @if ($ex['reply'])
                                    <div class="ml-auto mt-1.5 w-fit max-w-[75%] rounded-xl rounded-tr-sm bg-[#d9fdd3] px-2.5 pb-1 pt-1.5 text-[12.5px] text-slate-900 shadow-[0_1px_0.5px_rgba(0,0,0,0.13)]">
                                        {{ $ex['reply'] }}
                                        <span class="ml-1.5 inline-flex items-center gap-0.5 align-bottom text-[10px] text-slate-400">{{ $now->copy()->addMinute()->format('H:i') }}
                                            <svg viewBox="0 0 16 11" class="h-2.5 w-3.5" fill="#53bdeb"><path d="M11.07.66 4.8 7.33 2.43 4.81l-1 1.06 3.37 3.58L12.07 1.7zM15 .66 8.73 7.33l-.55-.58-1 1.06 1.55 1.64L16 1.7z"/></svg>
                                        </span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- Barra de digitar --}}
                    <div class="flex flex-none items-center gap-2 bg-[#f7f7f7] px-2.5 py-2">
                        <span class="text-[20px] leading-none text-[#007aff]">+</span>
                        <span class="h-8 flex-1 rounded-full bg-white ring-1 ring-black/5"></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="#007aff" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z" /></svg>
                    </div>
                </div>
            </div>
            <p class="mt-5 max-w-[330px] text-center text-[12.5px] text-slate-400 lg:hidden" x-text="({{ \Illuminate\Support\Js::from(collect($examples)->map(fn ($e) => $e['desc'])) }})[tab]"></p>
        </div>
    </div>
</section>
