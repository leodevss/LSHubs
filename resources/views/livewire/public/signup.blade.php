@php
    $steps = $this->stepList();
    $stepKeys = array_keys($steps);
    $position = array_search($step, $stepKeys, true);
    $position = $position === false ? 0 : $position;
    $total = count($steps);
    $base = config('ardesk.base_domain');
    $input = 'h-12 w-full rounded-2xl border-0 bg-white px-4 text-[16px] font-medium text-slate-900 ring-1 ring-slate-900/10 placeholder:font-normal placeholder:text-slate-400 transition focus:outline-none focus:ring-2 focus:ring-emerald-500';
    $label = 'mb-1.5 block text-[13px] font-bold text-slate-700';
    $primary = 'group inline-flex h-[3.25rem] w-full items-center justify-center gap-2 rounded-2xl bg-slate-900 text-[15px] font-bold text-white shadow-[0_14px_30px_-14px_rgba(15,23,42,0.6)] transition hover:bg-slate-700 active:scale-[0.985] disabled:opacity-60';
    $arrow = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4 transition group-hover:translate-x-1"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>';
    $check = '<span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3 w-3"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg></span>';
    $back = fn (int $to) => '<button type="button" wire:click="backTo('.$to.')" class="mb-5 inline-flex items-center gap-1.5 text-[13px] font-bold text-slate-500 transition hover:text-slate-900"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>Voltar</button>';
    $wa = 'https://wa.me/'.config('assistente.landing.whatsapp').'?text='.rawurlencode('Olá! Estou criando minha conta no LSHubs e queria tirar uma dúvida.');
@endphp
<div class="min-h-screen">
    {{-- Topo igual ao da página principal --}}
    <header class="sticky top-0 z-40 px-4 pt-3 sm:px-6">
        <div class="mx-auto flex max-w-6xl items-center justify-between rounded-2xl bg-white/70 px-4 py-2.5 shadow-[0_8px_30px_-12px_rgba(15,23,42,0.18)] ring-1 ring-slate-900/[0.06] backdrop-blur-xl">
            <a href="/" class="pl-1 text-[20px] font-extrabold tracking-[-0.03em]" aria-label="LSHubs">LSHubs<span class="text-emerald-500">.</span></a>
            <a href="{{ $wa }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-[13.5px] font-bold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-6 w-6 rounded-full">
                <span class="hidden sm:inline">Dúvidas? Fale com a gente</span><span class="sm:hidden">Ajuda</span>
            </a>
        </div>
    </header>

    <main class="px-5 pb-16 pt-8 sm:pt-12">
        <div class="mx-auto grid max-w-6xl items-start gap-10 lg:grid-cols-[minmax(0,1fr)_480px] lg:gap-16">

            {{-- Lado da promessa --}}
            <div class="min-w-0 text-center lg:pt-6 lg:text-left">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/80 py-1 pl-1 pr-3.5 text-[13px] font-semibold text-slate-700 shadow-sm ring-1 ring-slate-900/[0.07] backdrop-blur">
                    <span class="rounded-full bg-emerald-500 px-2 py-0.5 text-[11px] font-extrabold text-white">14 dias grátis</span>
                    sem cartão · cancele quando quiser
                </span>
                <h1 class="mt-5 text-[34px] font-extrabold leading-[1.05] tracking-[-0.035em] text-balance sm:text-[44px] lg:text-[52px]">
                    Seu Hub com o <span class="lp-grad">Léo</span> pronto em 2 minutos.
                </h1>
                <p class="mx-auto mt-4 max-w-xl text-[16px] leading-relaxed text-slate-500 lg:mx-0 sm:text-[18px]">
                    Um link só pra sua empresa: agenda, catálogo, cobrança e o Léo atendendo seus clientes por você.
                </p>

                <ul class="mt-7 hidden space-y-3 text-[15px] text-slate-700 lg:block">
                    <li class="flex gap-3">{!! $check !!} <span>Seu cliente marca, compra e paga sozinho, sem te chamar no WhatsApp pra tudo</span></li>
                    <li class="flex gap-3">{!! $check !!} <span>Cobrança automática com PIX e boleto, e lembrete no WhatsApp</span></li>
                    <li class="flex gap-3">{!! $check !!} <span>Você pede pro Léo e ele faz no sistema</span></li>
                </ul>

                {{-- Prévia: o endereço muda enquanto digita --}}
                <div class="relative mt-10 hidden lg:block">
                    <div class="lp-float w-[230px]">
                        @include('marketing._phone', ['src' => asset('img/demo/hub-v2.webp'), 'alt' => 'Exemplo de Hub Digital', 'lazy' => false])
                    </div>
                    <div class="absolute left-[170px] top-24 max-w-[300px] rounded-2xl bg-white/90 px-4 py-3 shadow-xl ring-1 ring-slate-900/[0.06] backdrop-blur-xl">
                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-400">Seu endereço</p>
                        <p class="mt-0.5 truncate text-[15px] font-extrabold text-slate-900">
                            <span class="text-emerald-600">{{ $subdomain !== '' ? $subdomain : 'suaempresa' }}</span>.{{ $base }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Formulário --}}
            <div class="min-w-0">
                <div class="rounded-[28px] bg-white/90 p-6 shadow-[0_40px_80px_-40px_rgba(15,23,42,0.35)] ring-1 ring-slate-900/[0.06] backdrop-blur-xl sm:p-8">
                    {{-- Passo a passo --}}
                    <div class="mb-6">
                        <div class="flex items-center justify-between text-[13px]">
                            <span class="font-bold text-slate-900">{{ $steps[$step] ?? '' }}</span>
                            <span class="font-semibold text-slate-400">Passo {{ $position + 1 }} de {{ $total }}</span>
                        </div>
                        <div class="mt-2.5 flex gap-1.5">
                            @foreach ($stepKeys as $i => $n)
                                <span class="h-1.5 flex-1 rounded-full transition-colors duration-300 {{ $i <= $position ? 'bg-emerald-500' : 'bg-slate-200' }}"></span>
                            @endforeach
                        </div>
                    </div>

                    {{-- 1. Empresa --}}
                    @if ($step === 1)
                        <form wire:submit="goToStep2" class="flex flex-col gap-5">
                            <div>
                                <h2 class="text-[22px] font-extrabold tracking-tight">Crie sua conta grátis</h2>
                                <p class="mt-1 text-[14.5px] text-slate-500">Comece pelo nome da sua empresa.</p>
                            </div>
                            <div>
                                <label for="su-name" class="{{ $label }}">Nome da empresa</label>
                                <input id="su-name" type="text" wire:model.live.debounce.250ms="name" placeholder="Ex.: Refrigeração Exemplo" autofocus class="{{ $input }}">
                                @error('name') <p class="mt-1.5 text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="su-sub" class="{{ $label }}">Endereço do seu Hub</label>
                                <div class="flex h-12 items-center overflow-hidden rounded-2xl bg-white ring-1 ring-slate-900/10 transition focus-within:ring-2 focus-within:ring-emerald-500">
                                    <input id="su-sub" type="text" wire:model.live.debounce.400ms="subdomain" placeholder="suaempresa" autocapitalize="none" autocomplete="off"
                                           class="h-full min-w-0 flex-1 border-0 bg-transparent px-4 text-[16px] font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:outline-none focus:ring-0">
                                    <span class="flex h-full shrink-0 items-center border-l border-slate-100 bg-slate-50 px-3.5 text-[13.5px] font-semibold text-slate-500">.{{ $base }}</span>
                                </div>
                                @error('subdomain')
                                    <p class="mt-1.5 text-[13px] font-semibold text-red-500">{{ $message }}</p>
                                @else
                                    <p class="mt-1.5 text-[12.5px] text-slate-500">É o link que você vai mandar pros clientes. Dá pra trocar por um domínio seu depois.</p>
                                @enderror
                            </div>
                            <button type="submit" wire:loading.attr="disabled" wire:target="goToStep2" class="{{ $primary }} mt-1">Continuar {!! $arrow !!}</button>
                        </form>
                    @endif

                    {{-- 2. Plano --}}
                    @if ($step === 2)
                        {!! $back(1) !!}
                        <h2 class="text-[22px] font-extrabold tracking-tight">Qual plano combina com você?</h2>
                        <p class="mt-1 text-[14.5px] text-slate-500">Todos têm 14 dias grátis e dá pra trocar depois. No anual, 2 meses saem de graça.</p>
                        <div class="mt-5 space-y-3">
                            <button type="button" wire:click="selectPlanSimple" class="group w-full rounded-3xl bg-white p-5 text-left ring-1 ring-slate-900/[0.08] transition hover:-translate-y-0.5 hover:ring-slate-900/20">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-[13px] font-bold text-slate-500">Hub Simples</p>
                                        <p class="mt-1 text-[30px] font-extrabold leading-none tracking-[-0.03em]">R$ {{ number_format(config('modules.hub_simple_price'), 2, ',', '.') }}<span class="text-[14px] font-semibold text-slate-400">/mês</span></p>
                                        <p class="mt-1 text-[12px] font-semibold text-slate-400">Menos de R$ {{ number_format(config('modules.hub_simple_price') / 30, 2, ',', '.') }} por dia</p>
                                    </div>
                                    <span class="mt-1 flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-700 transition group-hover:bg-slate-900 group-hover:text-white">{!! $arrow !!}</span>
                                </div>
                                <p class="mt-3 text-[14px] leading-snug text-slate-500">Pra quem só precisa de um link bonito e organizado: WhatsApp, Instagram, endereço e orçamento rápido.</p>
                            </button>

                            <button type="button" wire:click="selectPlanEssential" class="group w-full rounded-3xl bg-white p-5 text-left ring-1 ring-slate-900/[0.08] transition hover:-translate-y-0.5 hover:ring-emerald-400">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-[13px] font-bold text-emerald-700">Hub Essencial</p>
                                        <p class="mt-1 text-[30px] font-extrabold leading-none tracking-[-0.03em]">R$ {{ number_format(config('modules.hub_essential_price'), 2, ',', '.') }}<span class="text-[14px] font-semibold text-slate-400">/mês</span></p>
                                        <p class="mt-1 text-[12px] font-semibold text-slate-400">Cerca de R$ {{ number_format(config('modules.hub_essential_price') / 30, 2, ',', '.') }} por dia</p>
                                    </div>
                                    <span class="mt-1 flex h-9 w-9 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 transition group-hover:bg-emerald-600 group-hover:text-white">{!! $arrow !!}</span>
                                </div>
                                <p class="mt-3 text-[14px] leading-snug text-slate-500">Tudo do Simples mais <b class="text-slate-700">um módulo à sua escolha</b>: só a agenda, só o catálogo ou só as cobranças.</p>
                            </button>

                            <button type="button" wire:click="selectPlanFull" class="group relative w-full overflow-hidden rounded-3xl p-5 text-left text-white transition hover:-translate-y-0.5" style="background: linear-gradient(150deg, #0f766e 0%, #065f46 55%, #064e3b 100%); box-shadow: 0 30px 60px -30px rgba(6,95,70,0.8);">
                                <span class="absolute right-4 top-4 rounded-full bg-white/15 px-2.5 py-1 text-[11px] font-extrabold">Mais escolhido</span>
                                <p class="text-[13px] font-bold text-white/70">Hub Completo</p>
                                <p class="mt-1 text-[30px] font-extrabold leading-none tracking-[-0.03em]">R$ {{ number_format(config('modules.base_price'), 2, ',', '.') }}<span class="text-[14px] font-semibold text-white/60">/mês</span></p>
                                <p class="mt-1 text-[12px] font-semibold text-white/60">Cerca de R$ {{ number_format(config('modules.base_price') / 30, 2, ',', '.') }} por dia, tudo incluso</p>
                                <p class="mt-3 text-[14px] leading-snug text-white/80">Tudo do Simples, mais agendamento, catálogo, cobrança automática, área do cliente e ordens de serviço.</p>
                                <span class="mt-4 inline-flex items-center gap-1.5 text-[13.5px] font-bold">Escolher o Completo {!! $arrow !!}</span>
                            </button>
                        </div>
                    @endif

                    {{-- 3. Tipo de negócio --}}
                    @if ($step === 3)
                        {!! $back(2) !!}
                        <h2 class="text-[22px] font-extrabold tracking-tight">Qual é o seu negócio?</h2>
                        <p class="mt-1 text-[14.5px] text-slate-500">Assim já deixamos tudo configurado do jeito certo.</p>
                        <div class="mt-5 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            @foreach ($this->verticals() as $key => $vertical)
                                <button type="button" wire:click="selectVertical('{{ $key }}')" class="flex items-center gap-3 rounded-2xl bg-white px-3.5 py-3 text-left ring-1 ring-slate-900/[0.08] transition hover:-translate-y-0.5 hover:ring-emerald-400">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                        @switch($vertical['icon'])
                                            @case('scissors')
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><circle cx="6" cy="7.5" r="2.25" /><circle cx="6" cy="16.5" r="2.25" /><path stroke-linecap="round" stroke-linejoin="round" d="M7.7 9.1 19.5 19.5M19.5 4.5 7.7 14.9" /></svg>
                                                @break
                                            @case('heart')
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20.25c-.4 0-.79-.14-1.1-.4C6.6 16.4 3 13 3 9.1 3 6.3 5.2 4 8 4c1.6 0 3.1.8 4 2 .9-1.2 2.4-2 4-2 2.8 0 5 2.3 5 5.1 0 3.9-3.6 7.3-7.9 10.75-.31.26-.7.4-1.1.4Z" /></svg>
                                                @break
                                            @case('wrench')
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75a4.5 4.5 0 0 1-4.884 4.484c-1.076-.091-2.264.071-2.95.904l-7.152 8.684a2.548 2.548 0 1 1-3.586-3.586l8.684-7.152c.833-.686.995-1.874.904-2.95a4.5 4.5 0 0 1 6.336-4.486l-3.276 3.276a3.004 3.004 0 0 0 2.25 2.25l3.276-3.276c.256.565.398 1.192.398 1.852Z" /></svg>
                                                @break
                                            @case('coin')
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5v9m-2.5-6.75c0-1.036 1.12-1.875 2.5-1.875s2.5.84 2.5 1.875c0 1.036-1.12 1.5-2.5 1.5s-2.5.464-2.5 1.5c0 1.036 1.12 1.875 2.5 1.875s2.5-.84 2.5-1.875" /></svg>
                                                @break
                                            @case('shop')
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75 4.5 4.5h15l.75 5.25M3.75 9.75a2.25 2.25 0 0 0 4.5 0m-4.5 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m-4.5 0v9.75H5.25V9.75" /></svg>
                                                @break
                                            @default
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><circle cx="5" cy="12" r="1.5" /><circle cx="12" cy="12" r="1.5" /><circle cx="19" cy="12" r="1.5" /></svg>
                                        @endswitch
                                    </span>
                                    <span class="text-[14.5px] font-bold text-slate-900">{{ $vertical['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- 4. Módulo (Essencial: escolhe um) --}}
                    @if ($step === 4 && $planTier === 'essential')
                        {!! $back(2) !!}
                        <h2 class="text-[22px] font-extrabold tracking-tight">Qual módulo você quer?</h2>
                        <p class="mt-1 text-[14.5px] text-slate-500">No Essencial você escolhe um. Dá pra trocar ou ir pro Completo depois.</p>
                        <div class="mt-5 space-y-2.5">
                            @foreach ($this->moduleCatalog() as $key => $module)
                                @php
                                    $chosen = in_array($key, $selectedModules, true);
                                @endphp
                                <button type="button" wire:click="chooseOnlyModule('{{ $key }}')" class="flex w-full items-start gap-3 rounded-2xl px-4 py-3.5 text-left ring-1 transition {{ $chosen ? 'bg-emerald-50/70 ring-emerald-400' : 'bg-white ring-slate-900/[0.08] hover:ring-slate-900/20' }}">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full ring-2 {{ $chosen ? 'bg-emerald-500 ring-emerald-500' : 'ring-slate-300' }}">
                                        @if ($chosen) <span class="h-2 w-2 rounded-full bg-white"></span> @endif
                                    </span>
                                    <span>
                                        <span class="block text-[14.5px] font-bold text-slate-900">{{ $module['label'] }}</span>
                                        <span class="mt-0.5 block text-[13px] leading-snug text-slate-500">{{ $module['description'] }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                        @error('selectedModules') <p class="mt-3 text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror
                        <button type="button" wire:click="goToAccessStep" class="{{ $primary }} mt-5">Continuar {!! $arrow !!}</button>
                    @endif

                    {{-- 4. Módulos (Completo) --}}
                    @if ($step === 4 && $planTier !== 'essential')
                        {!! $back(3) !!}
                        <h2 class="text-[22px] font-extrabold tracking-tight">O que vai ter no seu Hub?</h2>
                        <p class="mt-1 text-[14.5px] text-slate-500">Já marcamos o que combina com o seu negócio. Tudo incluso no mesmo preço.</p>
                        <div class="mt-5 space-y-2.5">
                            @foreach ($this->moduleCatalog() as $key => $module)
                                <label class="flex cursor-pointer items-start gap-3 rounded-2xl bg-white px-4 py-3.5 ring-1 transition has-[:checked]:bg-emerald-50/60 has-[:checked]:ring-emerald-400 ring-slate-900/[0.08]">
                                    <input type="checkbox" wire:model.live="selectedModules" value="{{ $key }}" class="mt-0.5 h-5 w-5 shrink-0 rounded-md" style="accent-color: #10b981;">
                                    <span>
                                        <span class="block text-[14.5px] font-bold text-slate-900">{{ $module['label'] }}</span>
                                        <span class="mt-0.5 block text-[13px] leading-snug text-slate-500">{{ $module['description'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <div class="mt-5 flex items-center justify-between rounded-2xl bg-slate-900 px-5 py-4 text-white">
                            <span class="text-[13px] font-semibold text-white/70">{{ $this->planName() }} · depois dos 14 dias</span>
                            <span class="text-[20px] font-extrabold">R$ {{ number_format($this->totalPrice(), 2, ',', '.') }}<span class="text-[13px] font-semibold text-white/60">/mês</span></span>
                        </div>
                        <button type="button" wire:click="goToAccessStep" class="{{ $primary }} mt-4">Continuar {!! $arrow !!}</button>
                    @endif

                    {{-- 5. Acesso --}}
                    @if ($step === 5)
                        {!! $back($planTier === 'simple' ? 2 : 4) !!}
                        <h2 class="text-[22px] font-extrabold tracking-tight">Último passo: seu acesso</h2>
                        <p class="mt-1 text-[14.5px] text-slate-500">É com isso que você entra no painel da sua empresa.</p>

                        <div class="mt-5 flex items-center justify-between gap-3 rounded-2xl bg-emerald-50 px-4 py-3 ring-1 ring-emerald-200/70">
                            <span class="min-w-0">
                                <span class="block text-[13px] font-bold text-emerald-900">{{ $this->planName() }}</span>
                                <span class="block truncate text-[12.5px] text-emerald-800/70">{{ $subdomain }}.{{ $base }}</span>
                            </span>
                            <span class="shrink-0 text-right text-[16px] font-extrabold text-emerald-900">R$ {{ number_format($this->totalPrice(), 2, ',', '.') }}<span class="block text-[11px] font-semibold text-emerald-800/70">/mês após o teste · ou anual com 2 meses grátis</span></span>
                        </div>

                        <form wire:submit="save" class="mt-5 flex flex-col gap-4">
                            <div>
                                <label for="su-admin" class="{{ $label }}">Seu nome</label>
                                <input id="su-admin" type="text" wire:model="adminName" autocomplete="name" autofocus class="{{ $input }}">
                                @error('adminName') <p class="mt-1.5 text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="su-email" class="{{ $label }}">E-mail</label>
                                <input id="su-email" type="email" wire:model="adminEmail" autocomplete="email" placeholder="voce@email.com" class="{{ $input }}">
                                @error('adminEmail') <p class="mt-1.5 text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div x-data="{ show: false }">
                                <label for="su-pass" class="{{ $label }}">Senha</label>
                                <div class="relative">
                                    <input id="su-pass" :type="show ? 'text' : 'password'" type="password" wire:model="adminPassword" autocomplete="new-password" placeholder="Pelo menos 8 caracteres" class="{{ $input }} !pr-12">
                                    <button type="button" @click="show = ! show" :aria-label="show ? 'Esconder senha' : 'Mostrar senha'" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-400 hover:text-slate-700">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                    </button>
                                </div>
                                @error('adminPassword') <p class="mt-1.5 text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="su-ref" class="{{ $label }}">Código de indicação <span class="font-medium text-slate-400">(opcional)</span></label>
                                <input id="su-ref" type="text" wire:model.live.debounce.400ms="referralCode" placeholder="Ex.: AB12CD" class="{{ $input }} uppercase">
                                @if ($referralCode !== '')
                                    @if ($referrerName)
                                        <p class="mt-1.5 text-[13px] font-semibold text-emerald-700">Indicado por {{ $referrerName }}: vocês dois ganham 1 mês grátis quando sua assinatura começar!</p>
                                    @else
                                        <p class="mt-1.5 text-[13px] text-slate-500">Código não encontrado. Confira com quem te indicou.</p>
                                    @endif
                                @endif
                            </div>
                            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="{{ $primary }} mt-1">
                                <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">Criar minha conta {!! $arrow !!}</span>
                                <span wire:loading wire:target="save">Criando sua conta...</span>
                            </button>
                        </form>
                    @endif
                </div>

                <p class="mt-5 flex items-center justify-center gap-1.5 text-[12.5px] font-medium text-slate-500">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                    Sem cartão agora. Depois dos 14 dias, você paga só se continuar.
                </p>
            </div>
        </div>
    </main>
</div>
