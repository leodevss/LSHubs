@php
    $money = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');
    $doneCount = collect($checklist)->filter(fn ($s) => $s['done'])->count();
@endphp
<div class="space-y-6">

    {{-- Saudação + Léo (no estilo claro do painel: cartão branco, barra do Léo como uma busca) --}}
    <section class="relative overflow-hidden rounded-3xl bg-white p-5 ring-1 ring-neutral-200/80 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.28)] sm:p-7">
        <div class="pointer-events-none absolute -right-24 -top-24 h-64 w-64 rounded-full opacity-[0.10] blur-3xl" style="background: #10b981;" aria-hidden="true"></div>

        <div class="relative">
            <p class="text-[13px] font-semibold text-neutral-400">{{ ucfirst(now()->locale('pt_BR')->isoFormat('dddd, D [de] MMMM')) }}</p>
            <h1 class="mt-0.5 text-[26px] font-extrabold leading-tight tracking-tight text-neutral-900 sm:text-[30px]">{{ $greeting }}{{ $adminFirstName ? ', '.$adminFirstName : '' }}!</h1>
            <p class="mt-1 text-[14.5px] text-neutral-500">O que você quer resolver hoje? Peça ao Léo que ele faz por você.</p>
        </div>

        <form method="GET" action="{{ route('admin.leo') }}" class="relative mt-5">
            <label for="leo-quick" class="sr-only">Peça ao Léo</label>
            <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2">
                <span class="relative block">
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-10 w-10 rounded-full">
                    <span class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                </span>
            </span>
            <input id="leo-quick" name="q" type="text" autocomplete="off" maxlength="{{ config('assistente.leo.max_input_chars') }}"
                   placeholder="Peça ao Léo: cobra o João em 150 pra dia 20"
                   class="w-full rounded-2xl border-0 bg-neutral-50 py-4 pl-16 pr-16 text-[16px] text-neutral-900 ring-1 ring-neutral-200 transition placeholder:text-neutral-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/50 sm:text-[15px]">
            <button type="submit" aria-label="Pedir ao Léo"
                    class="absolute right-2 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-xl text-white transition hover:brightness-110 active:scale-95" style="background-color: #0d7a5f;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
            </button>
        </form>

        @if ($leoSuggestions)
            <div class="relative mt-3 flex gap-2 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible" style="scrollbar-width: none;">
                @foreach ($leoSuggestions as $suggestion)
                    <a href="{{ route('admin.leo', ['q' => $suggestion]) }}"
                       class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-[12.5px] font-semibold text-neutral-600 ring-1 ring-neutral-200 transition hover:text-emerald-800 hover:ring-emerald-300">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5 text-emerald-600"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" /></svg>
                        {{ $suggestion }}
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Números --}}
    @php
        $stats = array_values(array_filter([
            ['label' => 'Clientes', 'value' => $customersCount, 'tone' => 'text-neutral-900', 'route' => 'admin.customers.index'],
            $appointmentsToday !== null ? ['label' => 'Agendamentos hoje', 'value' => $appointmentsToday, 'tone' => 'text-neutral-900', 'route' => 'admin.appointments.index'] : null,
            $openServiceOrders !== null ? ['label' => 'OS abertas', 'value' => $openServiceOrders, 'tone' => 'text-neutral-900', 'route' => 'admin.service-orders.index'] : null,
            $receivedThisMonth !== null ? ['label' => 'Recebido no mês', 'value' => $money($receivedThisMonth), 'tone' => 'text-emerald-700', 'route' => 'admin.invoices.index'] : null,
            $overdueAmount !== null ? ['label' => 'Em atraso', 'value' => $money($overdueAmount), 'tone' => $overdueAmount > 0 ? 'text-red-600' : 'text-neutral-900', 'route' => 'admin.invoices.index', 'hint' => $overdueInvoices ? $overdueInvoices.' cobrança(s)' : null] : null,
        ]));
    @endphp
    <div class="grid grid-cols-2 {{ [1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3'][count($stats)] ?? 'lg:grid-cols-5' }} gap-3">
        @foreach ($stats as $stat)
            <a href="{{ route($stat['route']) }}" class="rounded-2xl bg-white border border-neutral-200/70 p-4 sm:p-5 hover:border-neutral-300 hover:shadow-sm transition {{ $loop->last && count($stats) % 2 === 1 ? 'col-span-2 lg:col-span-1' : '' }}">
                <div class="text-[12.5px] text-neutral-500">{{ $stat['label'] }}</div>
                <div class="mt-2 text-xl sm:text-2xl font-semibold tracking-tight tabular-nums whitespace-nowrap {{ $stat['tone'] }}">{{ $stat['value'] }}</div>
                @if (! empty($stat['hint']))<div class="text-[11.5px] text-neutral-400 mt-0.5">{{ $stat['hint'] }}</div>@endif
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 {{ $showChecklist ? 'lg:grid-cols-2' : '' }} gap-6">
        {{-- Hub --}}
        <section class="rounded-2xl bg-white border border-neutral-200/70 p-5 flex items-center gap-4" x-data="{ copied: false }">
            <div class="shrink-0 rounded-xl border border-neutral-200 p-1.5 bg-white">
                <img src="{{ $hubQrCodeUrl }}" alt="QR code do seu Hub Digital" class="h-20 w-20 rounded-lg" loading="lazy">
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm font-semibold text-neutral-900">Seu Hub Digital</span>
                    <span class="text-xs text-neutral-500">&middot; {{ $hubVisitsCount }} {{ $hubVisitsCount === 1 ? 'visita' : 'visitas' }}</span>
                    @if ($hubDevices)
                        <span class="text-xs text-neutral-500" title="Últimos 30 dias: {{ $hubDevices['mobile'] }} pelo celular, {{ $hubDevices['desktop'] }} pelo computador">&middot; {{ $hubDevices['mobile_pct'] }}% pelo celular</span>
                    @endif
                </div>
                <p class="text-xs text-neutral-500 mt-0.5 mb-2.5 truncate">{{ $hubUrl }}</p>
                <div class="flex items-center gap-2">
                    <button type="button"
                            x-on:click="navigator.clipboard.writeText('{{ $hubUrl }}'); copied = true; setTimeout(() => copied = false, 1500)"
                            class="whitespace-nowrap rounded-lg bg-neutral-900 text-white px-3 py-1.5 text-xs font-medium hover:bg-neutral-700 transition">
                        <span x-show="!copied">Copiar link</span>
                        <span x-show="copied" x-cloak>Copiado!</span>
                    </button>
                    <a href="{{ $hubUrl }}" target="_blank" rel="noopener" class="rounded-lg border border-neutral-200 px-3 py-1.5 text-xs text-neutral-700 hover:bg-neutral-50 transition">Abrir</a>
                    <a href="{{ route('admin.hub-settings.edit') }}" class="rounded-lg border border-neutral-200 px-3 py-1.5 text-xs text-neutral-700 hover:bg-neutral-50 transition">Editar</a>
                </div>
            </div>
        </section>

        {{-- Configuração (compacta, fechada por padrão, dá pra dispensar de vez) --}}
        @if ($showChecklist)
            <section class="rounded-2xl bg-white border border-neutral-200/70 p-5" x-data="{ open: false }">
                <div class="flex items-center gap-3">
                    <button type="button" @click="open = !open" class="flex-1 min-w-0 text-left">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-semibold text-neutral-900">Configuração da conta</span>
                            <span class="text-xs text-neutral-500">{{ $doneCount }} de {{ count($checklist) }}</span>
                        </div>
                        <div class="h-1.5 rounded-full bg-neutral-100 mt-2.5 overflow-hidden">
                            <div class="h-full rounded-full" style="width: {{ count($checklist) ? round($doneCount / count($checklist) * 100) : 0 }}%; background-color: #0d7a5f;"></div>
                        </div>
                        <span class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-emerald-700">
                            <span x-text="open ? 'Esconder passos' : 'Ver o que falta'"></span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                        </span>
                    </button>
                </div>

                <a href="{{ route('admin.leo', ['setup' => 1]) }}" class="mt-3 flex items-center justify-center gap-2 rounded-xl bg-[#1f9e6b] text-white py-2.5 text-sm font-bold hover:bg-[#188a5e] transition">
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-6 w-6 rounded-full ring-2 ring-white/30">
                    Configurar com o Léo
                </a>
                <div x-show="open" x-cloak x-transition class="mt-3 space-y-0.5">
                    @foreach ($checklist as $step)
                        <a href="{{ route($step['route']) }}" class="flex items-center gap-3 rounded-xl px-2 py-2 -mx-2 hover:bg-neutral-50 transition">
                            <span @class(['flex h-6 w-6 shrink-0 items-center justify-center rounded-full', 'bg-emerald-50 text-emerald-700' => $step['done'], 'bg-neutral-100 text-neutral-400' => ! $step['done']])>
                                @if ($step['done'])
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-3 w-3"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                @else
                                    <span class="h-1.5 w-1.5 rounded-full bg-neutral-300"></span>
                                @endif
                            </span>
                            <span @class(['text-[13px]', 'text-neutral-400 line-through' => $step['done'], 'text-neutral-800' => ! $step['done']])>{{ $step['label'] }}</span>
                        </a>
                    @endforeach
                    <button type="button" wire:click="hideChecklist" wire:confirm="Esconder a configuração da conta do painel? (Você pode fazer tudo pelo menu.)"
                            class="mt-2 text-xs text-neutral-400 hover:text-neutral-700 underline">Não mostrar mais</button>
                </div>
            </section>
        @endif
    </div>
</div>
