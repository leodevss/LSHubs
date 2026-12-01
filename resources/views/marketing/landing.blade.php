@php
    $simplePrice = number_format(config('modules.hub_simple_price'), 2, ',', '.');
    $fullPrice = number_format(config('modules.base_price'), 2, ',', '.');
    $wa = 'https://wa.me/'.config('assistente.landing.whatsapp').'?text='.rawurlencode('Olá! Vi o site do LSHubs e queria saber mais.');

    // Ramos atendidos -- o que o visitante precisa se enxergar logo de cara.
    $niches = [
        ['name' => 'Clínicas e consultórios', 'line' => 'Agenda online e lembretes', 'color' => '#0ea5e9', 'icon' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z'],
        ['name' => 'Salões e barbearias', 'line' => 'O cliente marca sozinho', 'color' => '#ec4899', 'icon' => 'm7.848 8.25 1.536.887M7.848 8.25a3 3 0 1 1-5.196-3 3 3 0 0 1 5.196 3Zm1.536.887a2.165 2.165 0 0 1 1.083 1.839c.005.351.054.695.14 1.024M9.384 9.137l2.077 1.199M7.848 15.75l1.536-.887m-1.536.887a3 3 0 1 1-5.196 3 3 3 0 0 1 5.196-3Zm1.536-.887a2.165 2.165 0 0 0 1.083-1.838c.005-.352.054-.695.14-1.025m-1.223 2.863 2.077-1.199m0-3.328a4.323 4.323 0 0 1 2.068-1.379l5.325-1.628a4.5 4.5 0 0 1 2.48-.044l.803.215-7.794 4.5m-2.882-1.664A4.33 4.33 0 0 0 10.607 12m3.736 0 7.794 4.5-.802.215a4.5 4.5 0 0 1-2.48-.043l-5.326-1.629a4.324 4.324 0 0 1-2.068-1.379M14.343 12l-2.882 1.664'],
        ['name' => 'Estética e beleza', 'line' => 'Pacotes, horários e cobrança', 'color' => '#a855f7', 'icon' => 'M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z'],
        ['name' => 'Refrigeração e climatização', 'line' => 'Ordens de serviço e contratos', 'color' => '#06b6d4', 'icon' => 'M12 3v18m-7.8-13.5 15.6 9m-15.6 0 15.6-9M9 4.5 12 6l3-1.5M9 19.5 12 18l3 1.5'],
        ['name' => 'Oficinas e assistência técnica', 'line' => 'Histórico do serviço pro cliente', 'color' => '#f59e0b', 'icon' => 'M21.75 6.75a4.5 4.5 0 0 1-4.884 4.484c-1.076-.091-2.264.071-2.95.904l-7.152 8.684a2.548 2.548 0 1 1-3.586-3.586l8.684-7.152c.833-.686.995-1.874.904-2.95a4.5 4.5 0 0 1 6.336-4.486l-3.276 3.276a3.004 3.004 0 0 0 2.25 2.25l3.276-3.276c.256.565.398 1.192.398 1.852Z'],
        ['name' => 'Pet shops', 'line' => 'Banho e tosa agendados', 'color' => '#f97316', 'icon' => 'M8.25 8.25a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm11.25 0a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0ZM10.125 4.875a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm7.5 0a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0ZM12 12c-3 0-5.25 3-5.25 5.25 0 1.5 1.125 2.25 2.625 2.25 1.125 0 1.875-.75 2.625-.75s1.5.75 2.625.75c1.5 0 2.625-.75 2.625-2.25C17.25 15 15 12 12 12Z'],
        ['name' => 'Lojas e varejo', 'line' => 'Catálogo com PIX e cartão', 'color' => '#10b981', 'icon' => 'M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z'],
        ['name' => 'Locação de equipamentos', 'line' => 'Contrato e cobrança recorrente', 'color' => '#6366f1', 'icon' => 'm21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9'],
    ];

    $gallery = [
        ['img' => 'hub-v2.webp', 'title' => 'Hub Digital'],
        ['img' => 'area-cliente-v2.webp', 'title' => 'Área do cliente'],
        ['img' => 'cobranca-v2.webp', 'title' => 'Cobrança'],
        ['img' => 'catalogo-v2.webp', 'title' => 'Catálogo'],
    ];

    $check = '<span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3 w-3"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg></span>';
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
<title>LSHubs | Automatize seu negócio e deixe o Léo resolver</title>
<meta name="description" content="LSHubs: agendamento, catálogo e cobrança num link só, com o Léo, assistente com IA. Seu cliente pergunta e resolve sozinho, e você pede em vez de procurar na plataforma.">
@php
    $site = 'https://'.config('ardesk.base_domain');
@endphp
<link rel="canonical" href="{{ $site }}/">
{{-- Ícone nos resultados do Google: quadrado, múltiplo de 48px, sempre no mesmo endereço. --}}
<link rel="icon" type="image/png" sizes="192x192" href="/favicon-192x192.png">
<link rel="icon" type="image/png" sizes="96x96" href="/favicon-96x96.png">
<link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png">
<link rel="shortcut icon" href="/favicon.ico">
<link rel="apple-touch-icon" href="/img/brand/apple-touch-icon.png?v=3">
{{-- Prévia quando o link é compartilhado (WhatsApp, Instagram, Facebook) --}}
<meta property="og:type" content="website">
<meta property="og:site_name" content="LSHubs">
<meta property="og:locale" content="pt_BR">
<meta property="og:url" content="{{ $site }}/">
<meta property="og:title" content="LSHubs | Automatize seu negócio e deixe o Léo resolver">
<meta property="og:description" content="Agendamento, catálogo e cobrança num link só, com o Léo, assistente com IA.">
<meta property="og:image" content="{{ $site }}/img/brand/ls-icon-full-1024.png">
<meta name="twitter:card" content="summary">
{{-- Diz ao Google o nome do site ("LSHubs", não "shubs") e qual é a logo --}}
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebSite',
            '@id' => $site.'/#website',
            'name' => 'LSHubs',
            'alternateName' => ['LS Hubs', 'lshubs', 'lshubs.com'],
            'url' => $site.'/',
            'inLanguage' => 'pt-BR',
            'publisher' => ['@id' => $site.'/#organization'],
        ],
        [
            '@type' => 'Organization',
            '@id' => $site.'/#organization',
            'name' => 'LSHubs',
            'alternateName' => 'LS Hubs',
            'url' => $site.'/',
            'logo' => ['@type' => 'ImageObject', 'url' => $site.'/img/brand/ls-icon-full-1024.png', 'width' => 1024, 'height' => 1024],
            'description' => 'Plataforma brasileira de atendimento e gestão para pequenos negócios: link de atendimento (Hub Digital), agendamento, catálogo, cobranças e o Léo, assistente com IA.',
            'founder' => ['@type' => 'Person', 'name' => 'Leonardo de Souza', 'url' => 'https://leodevss.github.io/', 'sameAs' => ['https://github.com/leodevss', 'https://www.linkedin.com/in/leonardo-de-souza-3a3247273/']],
        ],
        [
            '@type' => 'SoftwareApplication',
            'name' => 'LSHubs',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'url' => $site.'/',
            'image' => $site.'/img/brand/ls-icon-full-1024.png',
            'publisher' => ['@id' => $site.'/#organization'],
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
<meta name="theme-color" content="#f7f8fb">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
<style>
    .lp { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
    .lp-grad { color: #059669; }
    @keyframes lp-shine { to { background-position: 200% center; } }
    @keyframes lp-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
    .lp-float { animation: lp-float 6s ease-in-out infinite; }
    @keyframes lp-pop { 0% { opacity: 0; transform: translateY(14px) scale(.96); } 100% { opacity: 1; transform: none; } }
    .lp-pop { animation: lp-pop .7s cubic-bezier(.16,1,.3,1) both; }
    @keyframes lp-marquee { from { transform: translateX(0); } to { transform: translateX(-50%); } }
    .lp-marquee { animation: lp-marquee 40s linear infinite; }
    .lp-marquee:hover { animation-play-state: paused; }
    .lp-device { position: relative; height: fit-content; align-self: flex-start; border-radius: 2.75rem; padding: 7px; background: linear-gradient(150deg, #334155 0%, #0f172a 35%, #020617 100%); box-shadow: 0 0 0 1px rgba(15,23,42,.10), 0 45px 80px -32px rgba(15,23,42,.55), inset 0 0 0 1.5px rgba(255,255,255,.14); }
    .lp-device::before { content: ''; position: absolute; right: -2px; top: 22%; width: 3px; height: 13%; border-radius: 0 3px 3px 0; background: #1e293b; }
    .lp-screen { position: relative; display: flex; flex-direction: column; overflow: hidden; border-radius: 2.25rem; background: #f3f4f6; aspect-ratio: 739 / 1500; isolation: isolate; }
    .lp-status { position: relative; flex: none; height: 6%; display: flex; align-items: center; justify-content: space-between; padding: 0 9% 0 10%; color: #0f172a; font: 700 clamp(8px, 2.4vw, 11.5px)/1 -apple-system, 'Plus Jakarta Sans', system-ui, sans-serif; overflow: hidden; }
    .lp-status-bg { position: absolute; inset: -40% -10%; z-index: -1; background-size: 100% auto; background-position: center top; transform: scaleY(-1); filter: blur(10px) saturate(1.1); }
    .lp-island { position: absolute; left: 50%; top: 50%; width: 31%; height: 62%; transform: translate(-50%, -50%); border-radius: 999px; background: #020617; }
    .lp-icons { display: flex; align-items: center; gap: 4px; }
    .lp-icons svg { height: .8em; width: auto; }
    .lp-icons svg:last-child { height: .85em; }
    .lp-shot { display: block; width: 100%; flex: 1; min-height: 0; object-fit: cover; object-position: top; }
    .reveal { opacity: 0; transform: translateY(28px); transition: opacity .8s cubic-bezier(.16,1,.3,1), transform .8s cubic-bezier(.16,1,.3,1); }
    .reveal.in { opacity: 1; transform: none; }
    .lp-scroll { scrollbar-width: none; } .lp-scroll::-webkit-scrollbar { display: none; }
    @media (prefers-reduced-motion: reduce) { .lp-float, .lp-marquee, .lp-grad { animation: none; } .reveal { opacity: 1; transform: none; } }
</style>
</head>
<body class="lp antialiased text-slate-900 bg-[#f7f8fb] min-h-screen overflow-x-hidden">

</div>

<header class="sticky top-0 z-40 px-4 sm:px-6 pt-3">
    <div class="mx-auto max-w-6xl flex items-center justify-between rounded-2xl bg-white/70 backdrop-blur-xl ring-1 ring-slate-900/[0.06] shadow-[0_8px_30px_-12px_rgba(15,23,42,0.18)] px-4 py-2.5">
        <a href="#" class="pl-1 text-[20px] font-extrabold tracking-[-0.03em]" aria-label="LSHubs">LSHubs<span class="text-emerald-500">.</span></a>
        <nav class="hidden md:flex items-center gap-7 text-[14px] font-semibold text-slate-500">
            <a href="#leo" class="hover:text-slate-900 transition">Fale com o Léo</a>
            <a href="#video" class="hover:text-slate-900 transition">Pra você</a>
            <a href="#clientes" class="hover:text-slate-900 transition">Pro seu cliente</a>
            <a href="#precos" class="hover:text-slate-900 transition">Preços</a>
        </nav>
        <a href="{{ route('signup') }}" class="rounded-xl bg-slate-900 px-4 py-2.5 text-[13.5px] font-bold text-white hover:bg-slate-700 transition">Criar Hub grátis</a>
    </div>
</header>

{{-- Hero: à esquerda a proposta; à direita a janela de conversa com o Léo (o foco da página) --}}
@php
    $heroBenefits = [
        ['Atende seus clientes 24h', 'responde, agenda e vende pelo seu link'],
        ['Cobra no WhatsApp sozinho', 'PIX ou boleto, com lembrete automático'],
        ['Faz o trabalho no sistema', 'você pede por mensagem, ele faz'],
    ];
@endphp
<section class="px-5 pt-6 pb-14 sm:pt-14 sm:pb-20">
    <div class="mx-auto grid max-w-6xl items-center gap-7 sm:gap-10 lg:grid-cols-[1fr_1.02fr] lg:gap-14">
        {{-- Texto --}}
        <div class="min-w-0 text-center lg:text-left">
            <span class="lp-pop inline-flex items-center gap-2 rounded-full bg-white/80 py-1 pl-1 pr-3.5 text-[13px] font-semibold text-slate-700 shadow-sm ring-1 ring-slate-900/[0.07] backdrop-blur">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full">
                Conheça o Léo, seu assistente com IA
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>
            </span>
            <h1 class="lp-pop mt-5 text-[36px] font-extrabold leading-[1.03] tracking-[-0.04em] text-balance sm:text-[56px] lg:text-[62px]" style="animation-delay: 80ms;">
                Seu negócio no automático. <span class="lp-grad">É só pedir.</span>
            </h1>
            <p class="lp-pop mx-auto mt-4 max-w-lg text-[17px] leading-relaxed text-slate-500 text-balance sm:text-[19px] lg:mx-0" style="animation-delay: 160ms;">
                Agenda, catálogo e cobrança num link só.<span class="hidden sm:inline"> Sem buscas chatas na plataforma: <span class="font-semibold text-slate-800">basta pedir para a IA que ela resolve tudo.</span></span>
            </p>

            <ul class="lp-pop mx-auto mt-7 hidden max-w-md space-y-3 text-left lg:mx-0 lg:block" style="animation-delay: 220ms;">
                @foreach ($heroBenefits as [$bTitle, $bText])
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg></span>
                        <span class="text-[15px] text-slate-500"><strong class="font-bold text-slate-900">{{ $bTitle }}</strong> · {{ $bText }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="lp-pop mt-8 hidden items-center gap-4 lg:flex" style="animation-delay: 300ms;">
                <a href="{{ route('signup') }}" class="group inline-flex items-center justify-center gap-2 rounded-2xl bg-slate-900 px-7 py-4 text-[15px] font-bold text-white shadow-[0_18px_40px_-16px_rgba(15,23,42,0.6)] transition hover:bg-slate-800">
                    Criar meu Hub grátis
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4 transition group-hover:translate-x-1"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                </a>
                <a href="#video" class="inline-flex items-center gap-2 text-[15px] font-bold text-slate-700 transition hover:text-slate-900">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-emerald-600 shadow-sm ring-1 ring-slate-900/[0.07]"><svg viewBox="0 0 24 24" fill="currentColor" class="ml-0.5 h-3.5 w-3.5"><path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l11.1-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14Z" /></svg></span>
                    Ver em 1 minuto
                </a>
            </div>
            <p class="lp-pop mt-4 hidden text-[13px] font-medium text-slate-500 lg:block" style="animation-delay: 360ms;">14 dias grátis · sem cartão · a partir de <span class="font-bold text-slate-800">R$ {{ $simplePrice }}/mês</span></p>
        </div>

        {{-- Janela de conversa com o Léo --}}
        <div class="lp-pop relative min-w-0" style="animation-delay: 200ms;">
            <div id="leo" class="relative scroll-mt-28 overflow-hidden rounded-[30px] bg-white/90 shadow-[0_40px_90px_-40px_rgba(15,23,42,0.55)] ring-1 ring-slate-900/[0.07] backdrop-blur-xl">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-3.5">
                    <span class="relative shrink-0">
                        <img src="/img/leo/avatar-leo.webp?v=4" alt="Léo" class="h-11 w-11 rounded-full">
                        <span class="absolute bottom-0 right-0 h-3 w-3 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                    </span>
                    <div class="min-w-0 flex-1 text-left">
                        <div class="truncate text-[15px] font-extrabold text-slate-900">Léo <span class="hidden font-semibold text-slate-400 sm:inline">· assistente com IA</span></div>
                        <div class="truncate text-[12px] font-semibold text-emerald-600">online agora<span class="hidden sm:inline"> · responde na hora</span></div>
                    </div>
                </div>

                {{-- Convite do Léo --}}
                <div class="bg-slate-50/70 px-5 py-5 text-left">
                    <div class="flex items-end gap-2.5">
                        <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-8 w-8 shrink-0 rounded-full">
                        <div class="max-w-[88%] rounded-2xl rounded-bl-md bg-white px-4 py-3 text-[15px] leading-relaxed text-slate-700 shadow-sm ring-1 ring-slate-100">
                            Oi! Sou o <strong class="font-bold text-slate-900">Léo</strong>. Tire suas dúvidas sobre o LSHubs comigo, é <strong class="font-bold text-slate-900">rápido e prático</strong>.
                        </div>
                    </div>
                </div>

                {{-- A conversa de verdade começa aqui --}}
                <div class="border-t border-slate-100 bg-white px-5 pb-5 pt-4">
                    <livewire:public.landing-chat :demo-url="$realCustomer?->publicUrl('portal.hub')" />
                </div>
            </div>
        </div>

        {{-- Celular: botões e benefícios depois do chat --}}
        <div class="text-center lg:hidden">
            <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-center">
                <a href="{{ route('signup') }}" class="group inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-slate-900 px-7 py-4 text-[15px] font-bold text-white shadow-[0_18px_40px_-16px_rgba(15,23,42,0.6)] transition hover:bg-slate-800 sm:w-auto">
                    Criar meu Hub grátis
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                </a>
            </div>
            <p class="mt-3 text-[13px] font-medium text-slate-500">14 dias grátis · sem cartão · a partir de <span class="font-bold text-slate-800">R$ {{ $simplePrice }}/mês</span></p>
            <ul class="mx-auto mt-7 max-w-sm space-y-3 text-left">
                @foreach ($heroBenefits as [$bTitle, $bText])
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg></span>
                        <span class="text-[15px] text-slate-500"><strong class="font-bold text-slate-900">{{ $bTitle }}</strong> · {{ $bText }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <p class="mx-auto mt-10 max-w-6xl text-center text-[13px] text-slate-400">Pra barbearias, salões, clínicas, pet shops, oficinas, lojas e quem resolve tudo pelo WhatsApp.</p>
</section>

{{-- Vídeo: o Léo na prática (YouTube Shorts, vertical). Só carrega o YouTube quando a pessoa toca no play. --}}
<section id="video" class="px-5 py-14 sm:py-20 scroll-mt-24">
    {{-- Celular: título, vídeo, passos. Computador: título + passos à esquerda, vídeo à direita. --}}
    <div class="mx-auto grid max-w-6xl gap-10 lg:grid-cols-[1fr_auto] lg:grid-rows-[auto_1fr] lg:gap-x-20 lg:gap-y-0">
        <div class="reveal order-1 text-center lg:order-none lg:col-start-1 lg:row-start-1 lg:self-end lg:text-left">
            <p class="text-[12px] font-extrabold uppercase tracking-[0.18em] text-emerald-600">Pra você, lojista</p>
            <h2 class="mt-3 text-[30px] sm:text-[42px] font-extrabold tracking-[-0.03em] leading-tight text-balance">Em 1 minuto: você pede, o Léo faz.</h2>
            <p class="mx-auto mt-4 max-w-xl text-[16px] sm:text-[17px] leading-relaxed text-slate-500 lg:mx-0">O Léo no seu celular: você pede por mensagem e ele faz no sistema. Um lojista de verdade, do jeito que você usaria no dia a dia.</p>
        </div>

        <div class="reveal order-3 text-center lg:order-none lg:col-start-1 lg:row-start-2 lg:text-left">
            <ol class="mx-auto max-w-md space-y-4 text-left lg:mx-0 lg:mt-8">
                @foreach ([
                    ['Pergunta quem está devendo', 'O Léo mostra na hora quem não pagou e quanto falta receber.'],
                    ['Pede pra gerar uma cobrança', 'Um pedido em texto: "gera cobrança pro Leonardo de 30 reais". Ele confirma e faz.'],
                    ['O cliente recebe no WhatsApp', 'A mensagem chega no WhatsApp do cliente, com o link pra pagar por PIX ou boleto.'],
                ] as $i => [$stepTitle, $stepText])
                    <li class="flex gap-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-[15px] font-extrabold text-white shadow-lg shadow-emerald-600/25">{{ $i + 1 }}</span>
                        <span>
                            <span class="block text-[16px] font-bold text-slate-900">{{ $stepTitle }}</span>
                            <span class="block text-[14.5px] leading-relaxed text-slate-500">{{ $stepText }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
            <div class="mt-9 flex flex-col items-center gap-3 sm:flex-row lg:justify-start sm:justify-center">
                <a href="{{ route('signup') }}" class="w-full rounded-2xl bg-slate-900 px-7 py-4 text-center text-[15px] font-bold text-white shadow-[0_18px_40px_-16px_rgba(15,23,42,0.6)] transition hover:bg-slate-800 sm:w-auto">Quero o Léo no meu negócio</a>
                <a href="https://www.youtube.com/shorts/uVK4lFbGJ1g" target="_blank" rel="noopener" class="text-[14px] font-semibold text-slate-500 underline-offset-4 hover:text-slate-800 hover:underline">Assistir no YouTube</a>
            </div>
        </div>

        <div class="reveal order-2 mx-auto w-full max-w-[300px] sm:max-w-[320px] lg:order-none lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:w-[320px] lg:max-w-none lg:self-center xl:w-[340px]" x-data="{ playing: false }">
            <div class="relative overflow-hidden rounded-[2.4rem] bg-black p-2 shadow-[0_40px_80px_-30px_rgba(15,23,42,0.55)] ring-1 ring-slate-900/10">
                <div class="relative aspect-[9/16] overflow-hidden rounded-[2rem] bg-black">
                    <template x-if="playing">
                        <iframe src="https://www.youtube-nocookie.com/embed/uVK4lFbGJ1g?autoplay=1&rel=0&playsinline=1&modestbranding=1"
                                title="Léo.AI na prática para os lojistas" class="absolute inset-0 h-full w-full" frameborder="0"
                                allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                    </template>
                    <button type="button" x-show="! playing" @click="playing = true" class="group absolute inset-0 block h-full w-full" aria-label="Assistir ao vídeo do Léo">
                        <img src="/img/demo/leo-video-capa.webp?v=2" alt="Léo mostrando quem está devendo e gerando uma cobrança" loading="lazy" class="h-full w-full object-cover">
                        <span class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/5 to-transparent"></span>
                        <span class="absolute left-1/2 top-1/2 flex h-20 w-20 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 shadow-2xl transition group-hover:scale-110">
                            <svg viewBox="0 0 24 24" fill="#059669" class="ml-1 h-9 w-9"><path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l11.1-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14Z" /></svg>
                        </span>
                        <span class="absolute inset-x-0 bottom-6 text-center text-[14px] font-bold text-white">▶ Assistir · 1 min</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Pro seu cliente: o que o cliente final vê. Vídeo quando houver (config ardesk.landing_client_video), senão os prints. --}}
@php
    $clientVideo = config('ardesk.landing_client_video');
    $clientSteps = [
        ['hub-v2.webp', 'Abre o seu link', 'Na bio do Instagram ou no WhatsApp. Já vê sua marca, seus serviços e o Léo pronto pra atender.'],
        ['catalogo-v2.webp', 'Pergunta, agenda ou compra', 'Pergunta pro Léo do jeito dele, marca o horário ou compra pelo catálogo. Sozinho, a qualquer hora.'],
        ['area-cliente-v2.webp', 'Paga e acompanha', 'Na área do cliente vê as cobranças, paga por PIX ou boleto e fala com você no WhatsApp.'],
    ];
@endphp
<section id="clientes" class="scroll-mt-24 py-14 sm:py-20">
    <div class="reveal mx-auto max-w-2xl px-5 text-center">
        <p class="text-[12px] font-extrabold uppercase tracking-[0.18em] text-sky-600">Pro seu cliente</p>
        <h2 class="mt-3 text-[30px] font-extrabold leading-tight tracking-[-0.03em] text-balance sm:text-[42px]">Seu cliente resolve sozinho. Você só recebe.</h2>
        <p class="mx-auto mt-4 max-w-xl text-[16px] leading-relaxed text-slate-500 sm:text-[17px]">É assim que o seu cliente vê o seu negócio no celular, sem baixar nenhum app.</p>
    </div>

    @if ($clientVideo)
        <div class="reveal mx-auto mt-10 w-full max-w-[300px] px-5 sm:max-w-[320px]" x-data="{ playing: false }">
            <div class="relative overflow-hidden rounded-[2.4rem] bg-black p-2 shadow-[0_40px_80px_-30px_rgba(15,23,42,0.55)] ring-1 ring-slate-900/10">
                <div class="relative aspect-[9/16] overflow-hidden rounded-[2rem] bg-black">
                    <template x-if="playing">
                        <iframe src="https://www.youtube-nocookie.com/embed/{{ $clientVideo }}?autoplay=1&rel=0&playsinline=1&modestbranding=1" title="Como o cliente usa o Hub" class="absolute inset-0 h-full w-full" frameborder="0" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                    </template>
                    <button type="button" x-show="! playing" @click="playing = true" class="group absolute inset-0 block h-full w-full" aria-label="Assistir ao vídeo">
                        <img src="https://i.ytimg.com/vi/{{ $clientVideo }}/oar2.jpg" alt="" loading="lazy" class="h-full w-full object-cover">
                        <span class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/5 to-transparent"></span>
                        <span class="absolute left-1/2 top-1/2 flex h-20 w-20 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 shadow-2xl transition group-hover:scale-110">
                            <svg viewBox="0 0 24 24" fill="#0284c7" class="ml-1 h-9 w-9"><path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l11.1-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14Z" /></svg>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <div class="lp-scroll mt-12 flex snap-x snap-mandatory gap-6 overflow-x-auto px-5 pb-4 lg:mx-auto lg:grid lg:max-w-5xl lg:grid-cols-3 lg:gap-10 lg:overflow-visible" style="scroll-padding-inline: 1.25rem;">
        @foreach ($clientSteps as $i => [$img, $stepTitle, $stepText])
            <figure class="reveal w-[68vw] max-w-[260px] shrink-0 snap-center lg:w-auto lg:max-w-none" style="transition-delay: {{ $i * 90 }}ms;">
                <div class="mx-auto max-w-[250px]">
                    @include('marketing._phone', ['src' => asset('img/demo/'.$img), 'alt' => $stepTitle])
                </div>
                <figcaption class="mt-6 flex gap-3 text-left">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-600 text-[14px] font-extrabold text-white shadow-lg shadow-sky-600/25">{{ $i + 1 }}</span>
                    <span>
                        <span class="block text-[16px] font-bold text-slate-900">{{ $stepTitle }}</span>
                        <span class="mt-0.5 block text-[14px] leading-relaxed text-slate-500">{{ $stepText }}</span>
                    </span>
                </figcaption>
            </figure>
        @endforeach
    </div>

    @if ($realCustomer)
        <div class="reveal mt-10 px-5 text-center">
            <a href="{{ $realCustomer->publicUrl('portal.hub') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2.5 rounded-full bg-white px-5 py-2.5 text-[14px] font-bold text-slate-800 shadow-sm ring-1 ring-slate-900/[0.07] transition hover:shadow-md">
                <span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span></span>
                Abrir o Hub da {{ $realCustomer->name }} ao vivo
            </a>
        </div>
    @endif
</section>

{{-- Preços --}}
<section id="precos" class="px-5 py-16 scroll-mt-24" x-data="{ annual: false, plan: 'completo' }">
    @php
        $months = (int) config('modules.yearly_months_charged', 10);
        $fmt = fn (float $v) => number_format($v, 2, ',', '.');
        $plans = [
            'simples' => ['name' => 'Hub Simples', 'tag' => 'Seu link profissional', 'price' => (float) config('modules.hub_simple_price')],
            'essencial' => ['name' => 'Hub Essencial', 'tag' => '1 módulo à sua escolha', 'price' => (float) config('modules.hub_essential_price')],
            'completo' => ['name' => 'Hub Completo', 'tag' => 'Todos os módulos', 'price' => (float) config('modules.base_price')],
        ];
        foreach ($plans as $k => $pl) {
            $plans[$k]['year'] = round($pl['price'] * $months, 2);
            $plans[$k]['yearMonth'] = round($pl['price'] * $months / 12, 2);
        }
        $x = '<span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-2.5 w-2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg></span>';
        $tick = '<span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3 w-3"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg></span>';
    @endphp
    <div class="mx-auto max-w-6xl">
        <div class="reveal mx-auto max-w-2xl text-center">
            <p class="text-[12px] font-extrabold uppercase tracking-[0.18em] text-emerald-600">Preços</p>
            <h2 class="mt-3 text-[30px] font-extrabold leading-tight tracking-[-0.03em] sm:text-[40px]">Um plano pra cada momento do seu negócio.</h2>
            <p class="mt-3 text-[16px] text-slate-500">Preço fixo, sem taxa de adesão e sem fidelidade. Teste 14 dias grátis antes de decidir.</p>
        </div>

        {{-- Mensal / Anual --}}
        <div class="reveal mt-8 flex justify-center">
            <div class="relative inline-flex rounded-full bg-white p-1 shadow-sm ring-1 ring-slate-900/[0.08]">
                <button type="button" @click="annual = false" class="rounded-full px-5 py-2 text-[14px] font-bold transition" :class="! annual ? 'bg-slate-900 text-white' : 'text-slate-500'">Mensal</button>
                <button type="button" @click="annual = true" class="rounded-full px-5 py-2 text-[14px] font-bold transition" :class="annual ? 'bg-slate-900 text-white' : 'text-slate-500'">Anual</button>
                <span class="absolute -right-3 -top-3 rounded-full bg-amber-400 px-2.5 py-1 text-[11px] font-extrabold text-amber-950 shadow">2 meses grátis</span>
            </div>
        </div>

        {{-- Celular: um plano por vez, escolhido nas abas --}}
        <div class="reveal mt-6 grid grid-cols-3 gap-1 rounded-2xl bg-white p-1 shadow-sm ring-1 ring-slate-900/[0.08] lg:hidden" role="tablist">
            @foreach ($plans as $key => $pl)
                <button type="button" role="tab" @click="plan = '{{ $key }}'" :aria-selected="plan === '{{ $key }}'"
                        class="rounded-xl px-1 py-2 text-center transition" :class="plan === '{{ $key }}' ? '{{ $key === 'completo' ? 'bg-emerald-700 text-white' : 'bg-slate-900 text-white' }}' : 'text-slate-600'">
                    <span class="block text-[13px] font-extrabold">{{ str_replace('Hub ', '', $pl['name']) }}</span>
                    <span class="block text-[11px] font-semibold opacity-75" x-text="annual ? 'R$ {{ $fmt($pl['yearMonth']) }}' : 'R$ {{ $fmt($pl['price']) }}'">R$ {{ $fmt($pl['price']) }}</span>
                </button>
            @endforeach
        </div>

        <div class="mt-5 grid items-stretch gap-5 lg:mt-10 lg:grid-cols-3">
            @foreach ($plans as $key => $pl)
                @php
                    $hero = $key === 'completo';
                    [$mInt, $mCents] = explode(',', $fmt($pl['price']));
                    [$aInt, $aCents] = explode(',', $fmt($pl['yearMonth']));
                @endphp
                <div :class="plan === '{{ $key }}' ? '' : 'max-lg:hidden'" class="reveal relative flex flex-col overflow-hidden rounded-[26px] p-6 sm:p-7 lg:rounded-[30px] {{ $hero ? 'text-white shadow-[0_40px_90px_-35px_rgba(13,122,95,0.8)] lg:order-none lg:-my-3 lg:py-10' : 'bg-white/85 shadow-[0_20px_50px_-30px_rgba(15,23,42,0.3)] ring-1 ring-slate-900/[0.06] backdrop-blur' }}"
                     @if ($hero) style="background: radial-gradient(120% 120% at 100% 0%, rgba(110,231,183,0.35), transparent 55%), linear-gradient(145deg, #0d7a5f, #064e3b);" @endif>
                    @if ($hero)
                        <span class="absolute right-6 top-6 rounded-full bg-white px-3 py-1 text-[11.5px] font-extrabold text-emerald-800 shadow">Mais escolhido</span>
                    @endif
                    <h3 class="text-[18px] font-extrabold {{ $hero ? '' : 'text-slate-900' }}">{{ $pl['name'] }}</h3>
                    <p class="text-[13px] {{ $hero ? 'text-emerald-100/80' : 'text-slate-500' }}">{{ $pl['tag'] }}</p>

                    <div class="mt-4 flex items-start gap-1 sm:mt-6">
                        <span class="mt-2 text-[17px] font-bold {{ $hero ? 'text-emerald-100/70' : 'text-slate-400' }}">R$</span>
                        <span class="text-[46px] sm:text-[54px] font-extrabold leading-none tracking-[-0.04em]" x-text="annual ? '{{ $aInt }}' : '{{ $mInt }}'">{{ $mInt }}</span>
                        <span class="mt-1.5 text-[20px] font-extrabold" x-text="annual ? ',{{ $aCents }}' : ',{{ $mCents }}'">,{{ $mCents }}</span>
                        <span class="ml-1 self-end pb-1.5 text-[14px] font-semibold {{ $hero ? 'text-emerald-100/70' : 'text-slate-400' }}">/mês</span>
                    </div>
                    <p class="mt-1 text-[13px] lg:min-h-[2.5em] font-semibold {{ $hero ? 'text-emerald-100/85' : 'text-slate-500' }}">
                        <span x-show="! annual">Cerca de R$ {{ $fmt($pl['price'] / 30) }} por dia</span>
                        <span x-show="annual" x-cloak>R$ {{ $fmt($pl['year']) }} por ano · economiza R$ {{ $fmt($pl['price'] * 12 - $pl['year']) }}</span>
                    </p>

                    <a href="{{ route('signup') }}" class="group mt-5 flex items-center justify-center gap-2 rounded-2xl py-3.5 text-[14.5px] font-extrabold transition {{ $hero ? 'bg-white text-emerald-800 hover:bg-emerald-50' : ($key === 'essencial' ? 'bg-slate-900 text-white hover:bg-slate-700' : 'bg-slate-100 text-slate-800 hover:bg-slate-200') }}">
                        Testar 14 dias grátis
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4 transition group-hover:translate-x-1"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                    </a>

                    <ul class="mt-6 space-y-2.5 text-[14px] {{ $hero ? '' : 'text-slate-700' }}">
                        @if ($key === 'simples')
                            <li class="flex gap-3">{!! $check !!} <span>Hub com a sua logo, capa e cores</span></li>
                            <li class="flex gap-3">{!! $check !!} <span>Botões de WhatsApp, Instagram, site e endereço</span></li>
                            <li class="flex gap-3">{!! $check !!} <span>Orçamento rápido direto no WhatsApp</span></li>
                            <li class="flex gap-3">{!! $check !!} <span>Portfólio e "Nossa história"</span></li>
                            <li class="flex gap-3 text-slate-400">{!! $x !!} <span>Agenda, catálogo e cobranças</span></li>
                        @elseif ($key === 'essencial')
                            <li class="flex gap-3">{!! $check !!} <span><b>Tudo do Simples</b></span></li>
                            <li class="flex gap-3">{!! $check !!} <span><b>1 módulo à escolha:</b> agendamento, catálogo, cobranças, ordens de serviço ou contrato</span></li>
                            <li class="flex gap-3">{!! $check !!} <span>Mensagens automáticas no WhatsApp do módulo</span></li>
                            <li class="flex gap-3">{!! $check !!} <span>Ideal pra quem quer começar só pela agenda ou só pelo catálogo</span></li>
                        @else
                            @foreach (['Tudo do Simples, com todos os módulos', 'O Léo atendendo no seu Hub, 24 horas', 'O Léo no seu celular: você pede, ele faz', 'Agenda, catálogo com PIX/boleto/cartão', 'Cobrança e mensalidade automáticas', 'Área do cliente, contrato e ordens de serviço', 'Avaliações com cupom de desconto'] as $item)
                                <li class="flex gap-2.5">{!! $tick !!} <span>{{ $item }}</span></li>
                            @endforeach
                        @endif
                    </ul>
                </div>
            @endforeach
        </div>

        <div class="reveal mt-8 flex flex-wrap justify-center gap-2 sm:mt-10">
            @foreach (['14 dias grátis', 'Sem cartão pra testar', 'Sem fidelidade', 'Sem taxa de adesão', 'Troque de plano quando quiser', 'Suporte pelo WhatsApp'] as $promise)
                <span class="{{ $loop->index >= 3 ? 'hidden sm:inline-flex' : 'inline-flex' }} items-center gap-1.5 rounded-full bg-white/80 px-3 py-1.5 text-[12.5px] font-bold text-slate-700 ring-1 ring-slate-900/[0.06] sm:px-3.5 sm:py-2 sm:text-[13px]">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5 text-emerald-600"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    {{ $promise }}
                </span>
            @endforeach
        </div>
        <p class="reveal mt-5 text-center text-[13.5px] text-slate-500">
            <span class="font-bold text-slate-700">Indique e ganhe:</span> cada amigo que assinar vale 1 mês grátis pra você e pra ele.
        </p>
    </div>
</section>

{{-- Chamada final: card claro com uma mini conversa com o Léo --}}
<section class="px-5 pb-16 pt-6">
    <div class="reveal mx-auto grid max-w-5xl items-center gap-10 overflow-hidden rounded-[32px] bg-white px-6 py-10 shadow-[0_40px_90px_-45px_rgba(15,23,42,0.45)] ring-1 ring-slate-900/[0.06] sm:px-12 sm:py-14 lg:grid-cols-[1.1fr_1fr] lg:gap-14">
        <div class="text-center lg:text-left">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[12px] font-bold text-emerald-700">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                14 dias grátis · sem cartão
            </span>
            <h2 class="mt-4 text-[32px] font-extrabold leading-[1.08] tracking-[-0.035em] text-balance sm:text-[44px]">Pare de procurar.<br>Comece a <span class="lp-grad">pedir</span>.</h2>
            <p class="mx-auto mt-4 max-w-md text-[16px] leading-relaxed text-slate-500 lg:mx-0">Seu Hub com o Léo fica pronto em menos de 2 minutos. Depois é só pedir.</p>
            <div class="mt-8 hidden flex-col gap-3 sm:flex-row lg:flex">
                <a href="{{ route('signup') }}" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-slate-900 px-7 py-4 text-[15px] font-bold text-white shadow-[0_18px_40px_-16px_rgba(15,23,42,0.6)] transition hover:bg-slate-800">Criar meu Hub grátis</a>
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-6 py-4 text-[15px] font-bold text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#25D366" class="h-5 w-5"><path d="M12.04 2c-5.46 0-9.9 4.44-9.9 9.9 0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.87 9.87 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.44 9.9-9.9 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm5.8 14.06c-.24.68-1.42 1.3-1.95 1.35-.5.05-1.13.07-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.17-4.94-4.36-.14-.2-1.18-1.57-1.18-3s.75-2.13 1.02-2.42c.26-.29.58-.36.77-.36h.55c.18 0 .42-.07.65.5.24.58.82 2 .89 2.15.07.14.12.31.02.5-.1.2-.14.31-.29.48-.14.17-.3.38-.43.51-.14.14-.29.3-.13.59.17.29.74 1.22 1.58 1.97 1.09.97 2 1.27 2.29 1.42.29.14.46.12.62-.07.17-.2.72-.84.91-1.13.19-.29.38-.24.65-.14.26.1 1.68.79 1.97.93.29.15.48.22.55.34.07.12.07.7-.17 1.38Z"/></svg>
                    Falar no WhatsApp
                </a>
            </div>
        </div>

        {{-- Mini conversa --}}
        <div class="relative rounded-[26px] bg-slate-50 p-4 ring-1 ring-slate-900/[0.05] sm:p-5">
            <div class="flex items-center gap-3 border-b border-slate-200/70 pb-3">
                <span class="relative shrink-0">
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-11 w-11 rounded-full">
                    <span class="absolute bottom-0 right-0 h-3 w-3 rounded-full bg-emerald-500 ring-2 ring-slate-50"></span>
                </span>
                <div class="text-left">
                    <div class="text-[14px] font-extrabold text-slate-900">Léo</div>
                    <div class="text-[12px] text-emerald-600 font-semibold">online agora</div>
                </div>
            </div>
            <div class="space-y-2.5 pt-4 text-left text-[14px] leading-relaxed">
                <div class="flex justify-end">
                    <div class="max-w-[85%] rounded-2xl rounded-tr-md px-3.5 py-2 text-white" style="background: linear-gradient(135deg, #10b981, #0d7a5f);">Quero o Léo no meu negócio!</div>
                </div>
                <div class="flex items-end gap-2">
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 shrink-0 rounded-full">
                    <div class="max-w-[85%] rounded-2xl rounded-bl-md bg-white px-3.5 py-2 text-slate-700 shadow-sm ring-1 ring-slate-100">Bora! Em 2 minutos seu Hub tá no ar, com a sua marca.</div>
                </div>
                <div class="flex items-end gap-2">
                    <span class="w-7 shrink-0"></span>
                    <div class="max-w-[85%] rounded-2xl rounded-bl-md bg-white px-3.5 py-2 text-slate-700 shadow-sm ring-1 ring-slate-100">Testa <strong class="font-bold text-slate-900">14 dias grátis</strong>, sem cartão. Se não curtir, é só não continuar.</div>
                </div>
            </div>
            {{-- No celular os botões vêm aqui, como respostas da conversa --}}
            <div class="mt-5 flex flex-col gap-2.5 lg:hidden">
                <a href="{{ route('signup') }}" class="rounded-2xl bg-slate-900 px-6 py-4 text-center text-[15px] font-bold text-white shadow-[0_18px_40px_-16px_rgba(15,23,42,0.6)] transition hover:bg-slate-800">Criar meu Hub grátis</a>
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-6 py-3.5 text-[15px] font-bold text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#25D366" class="h-5 w-5"><path d="M12.04 2c-5.46 0-9.9 4.44-9.9 9.9 0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.87 9.87 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.44 9.9-9.9 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm5.8 14.06c-.24.68-1.42 1.3-1.95 1.35-.5.05-1.13.07-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.17-4.94-4.36-.14-.2-1.18-1.57-1.18-3s.75-2.13 1.02-2.42c.26-.29.58-.36.77-.36h.55c.18 0 .42-.07.65.5.24.58.82 2 .89 2.15.07.14.12.31.02.5-.1.2-.14.31-.29.48-.14.17-.3.38-.43.51-.14.14-.29.3-.13.59.17.29.74 1.22 1.58 1.97 1.09.97 2 1.27 2.29 1.42.29.14.46.12.62-.07.17-.2.72-.84.91-1.13.19-.29.38-.24.65-.14.26.1 1.68.79 1.97.93.29.15.48.22.55.34.07.12.07.7-.17 1.38Z"/></svg>
                    Falar no WhatsApp
                </a>
            </div>
        </div>
    </div>
</section>

<footer class="px-5 pb-8 pt-4">
    <div class="mx-auto max-w-6xl">
        <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr] border-t border-slate-200/80 pt-12">
            <div>
                <a href="#" class="text-[24px] font-extrabold tracking-[-0.03em]" aria-label="LSHubs">LSHubs<span class="text-emerald-500">.</span></a>
                <p class="mt-4 max-w-xs text-[14px] leading-relaxed text-slate-500">Agendamento, catálogo e cobrança num link só, com o Léo, o assistente que atende seus clientes e resolve o seu dia.</p>
                <a href="#leo" class="mt-5 inline-flex items-center gap-2.5 rounded-full bg-white ring-1 ring-slate-900/[0.07] shadow-sm pl-1 pr-4 py-1 text-[13px] font-bold text-slate-700 hover:shadow-md transition">
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full">
                    Converse com o Léo
                </a>
            </div>
            <div>
                <h3 class="text-[12px] font-extrabold uppercase tracking-[0.14em] text-slate-400">Produto</h3>
                <ul class="mt-4 space-y-3 text-[14px] font-semibold text-slate-600">
                    <li><a href="#leo" class="hover:text-slate-900 transition">Fale com o Léo</a></li>
                    <li><a href="#video" class="hover:text-slate-900 transition">Pra você, lojista</a></li>
                    <li><a href="#clientes" class="hover:text-slate-900 transition">Pro seu cliente</a></li>
                    <li><a href="#precos" class="hover:text-slate-900 transition">Preços</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-[12px] font-extrabold uppercase tracking-[0.14em] text-slate-400">Comece</h3>
                <ul class="mt-4 space-y-3 text-[14px] font-semibold text-slate-600">
                    <li><a href="{{ route('signup') }}" class="hover:text-slate-900 transition">Criar meu Hub grátis</a></li>
                    @if ($realCustomer)
                        <li><a href="{{ $realCustomer->publicUrl('portal.hub') }}" target="_blank" rel="noopener" class="hover:text-slate-900 transition">Ver um Hub ao vivo</a></li>
                    @endif
                    <li><a href="https://lewsoftt.lshubs.com" target="_blank" rel="noopener" class="hover:text-slate-900 transition">Sistemas sob medida · LewSoft</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-[12px] font-extrabold uppercase tracking-[0.14em] text-slate-400">Contato</h3>
                <ul class="mt-4 space-y-3 text-[14px] font-semibold text-slate-600">
                    <li><a href="{{ $wa }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 hover:text-slate-900 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#25D366" class="h-4 w-4"><path d="M12.04 2c-5.46 0-9.9 4.44-9.9 9.9 0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.87 9.87 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.44 9.9-9.9 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm5.78 14.13c-.24.68-1.4 1.32-1.93 1.37-.5.05-.98.24-3.34-.7-2.85-1.14-4.62-4.07-4.76-4.26-.14-.19-1.14-1.51-1.14-2.88 0-1.37.72-2.04.97-2.32.25-.28.55-.35.73-.35.19 0 .37 0 .53.01.17.01.4-.06.62.48.24.58.81 2 .88 2.14.07.14.12.31.02.5-.1.19-.15.31-.29.48-.14.17-.3.37-.43.5-.14.14-.29.29-.13.57.17.28.75 1.24 1.61 2.01 1.11 1 2.04 1.31 2.32 1.45.28.14.44.12.6-.07.17-.19.71-.83.9-1.11.19-.29.38-.24.63-.14.26.1 1.65.78 1.93.92.28.14.47.21.53.33.07.12.07.68-.17 1.36Z" /></svg>
                        WhatsApp
                    </a></li>
                    <li><a href="mailto:leosouzadevs@gmail.com" class="hover:text-slate-900 transition break-all">leosouzadevs@gmail.com</a></li>
                </ul>
            </div>
        </div>
        <div class="mt-12 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-slate-200/80 pt-6 text-[12.5px] text-slate-400">
            <p>&copy; {{ now()->year }} LSHubs · Um produto LewSoft</p>
            <p class="flex items-center gap-4">
                <span class="inline-flex items-center gap-1.5"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>Dados protegidos pela LGPD</span>
                <span>Pagamentos via Asaas</span>
            </p>
        </div>
    </div>
</footer>

<script>
    // Animação de entrada ao rolar a página.
    (() => {
        const els = document.querySelectorAll('.reveal');
        if (! ('IntersectionObserver' in window)) { els.forEach(e => e.classList.add('in')); return; }
        const io = new IntersectionObserver((entries) => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        els.forEach(e => io.observe(e));
    })();
</script>
@livewireScripts
</body>
</html>
