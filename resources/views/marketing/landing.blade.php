<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>LSHubs — Agendamento, clientes e cobrança num painel só | LewSoft</title>
<meta name="description" content="Cliente marca o próprio horário, cobrança de PIX/boleto sai sozinha e o WhatsApp avisa tudo automaticamente. Um sistema, módulos que você escolhe, feito pra salão, oficina, clínica e qualquer negócio de serviço.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,440;0,9..144,520;0,9..144,600;1,9..144,440;1,9..144,520&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; }

    :root {
        --bg: #f6efe3;
        --surface: #fffcf6;
        --surface-2: #efe4d2;
        --border: #e1d2b8;
        --ink: #2b1f16;
        --muted: #7c6a54;
        --accent: #be5136;
        --accent-2: #5c6b49;
        --accent-soft: rgba(190, 81, 54, 0.12);
        --accent2-soft: rgba(92, 107, 73, 0.13);
        --good: #4f7a4a;
        --mono: ui-monospace, "SF Mono", "Cascadia Code", Menlo, Consolas, monospace;
        --display: "Fraunces", ui-serif, Georgia, serif;
        --body-font: "Work Sans", -apple-system, "Segoe UI", ui-sans-serif, system-ui, sans-serif;
        --ease: cubic-bezier(0.16, 1, 0.3, 1);
    }

    /* Deliberately a single committed look, regardless of the visitor's OS
       dark-mode setting -- this warm/cream direction IS the brand choice,
       not a "light theme" half of a pair. */

    html { scroll-behavior: smooth; }

    body {
        margin: 0;
        background: var(--bg);
        color: var(--ink);
        font-family: var(--body-font);
        -webkit-font-smoothing: antialiased;
        line-height: 1.6;
        overflow-x: hidden;
    }

    a { color: inherit; }

    .wrap { max-width: 1120px; margin: 0 auto; padding: 0 24px; }

    .eyebrow {
        font-family: var(--mono);
        font-size: 12px;
        font-weight: 500;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: var(--muted);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .eyebrow .dot { width: 6px; height: 6px; border-radius: 999px; background: var(--accent); position: relative; }
    .eyebrow .dot::after {
        content: ''; position: absolute; inset: -4px; border-radius: 999px; border: 1px solid var(--accent);
        animation: pulse-ring 2.6s var(--ease) infinite;
    }
    @keyframes pulse-ring {
        0% { transform: scale(0.6); opacity: 0.8; }
        100% { transform: scale(1.8); opacity: 0; }
    }

    /* ---------- motion ---------- */
    @keyframes fade-up {
        from { opacity: 0; transform: translateY(16px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes drift {
        0%, 100% { transform: translate(0, 0) scale(1); }
        50% { transform: translate(14px, -18px) scale(1.04); }
    }
    @keyframes shine-sweep {
        from { transform: translateX(-150%) skewX(-12deg); }
        to { transform: translateX(250%) skewX(-12deg); }
    }
    @keyframes marquee {
        from { transform: translateX(0); }
        to { transform: translateX(-50%); }
    }

    .fade-up { animation: fade-up 0.8s var(--ease) both; }
    .reveal { opacity: 0; }
    .reveal.in-view { animation: fade-up 0.8s var(--ease) both; }

    .lift { transition: transform 0.3s var(--ease), box-shadow 0.3s ease, border-color 0.3s ease; }
    .lift:hover { transform: translateY(-5px); border-color: color-mix(in srgb, var(--ink) 22%, var(--border)); }

    .shine { position: relative; overflow: hidden; }
    .shine::after {
        content: ''; position: absolute; inset: 0;
        background: linear-gradient(115deg, transparent 42%, rgba(255,255,255,0.35) 50%, transparent 58%);
        transform: translateX(-150%) skewX(-12deg);
        pointer-events: none;
    }
    .shine:hover::after { animation: shine-sweep 0.9s ease; }

    @media (prefers-reduced-motion: reduce) {
        html { scroll-behavior: auto; }
        .fade-up, .reveal.in-view, .shine:hover::after { animation: none !important; opacity: 1 !important; transform: none !important; }
        .reveal { opacity: 1; }
        .eyebrow .dot::after { animation: none; }
        .glow-orb { animation: none !important; }
        .lift:hover { transform: none; }
    }

    /* ---------- header ---------- */
    header.site {
        position: sticky; top: 0; z-index: 30;
        background: color-mix(in srgb, var(--bg) 88%, transparent);
        backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--border);
    }
    .site-nav { display: flex; align-items: center; justify-content: space-between; padding: 18px 0; }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 15px; letter-spacing: -0.01em; text-decoration: none; }
    .brand .mark {
        width: 27px; height: 27px; border-radius: 8px;
        background: var(--accent);
        display: flex; align-items: center; justify-content: center;
        font-family: var(--display); font-style: italic; font-weight: 600; font-size: 15px; color: var(--surface);
        flex-shrink: 0;
    }
    .site-nav nav { display: none; gap: 30px; font-size: 14px; color: var(--muted); }
    .site-nav nav a { text-decoration: none; position: relative; padding-bottom: 2px; }
    .site-nav nav a::after {
        content: ''; position: absolute; left: 0; right: 100%; bottom: 0; height: 1px; background: var(--accent);
        transition: right 0.25s var(--ease);
    }
    .site-nav nav a:hover { color: var(--ink); }
    .site-nav nav a:hover::after { right: 0; }
    @media (min-width: 760px) { .site-nav nav { display: flex; } }

    .btn {
        display: inline-flex; align-items: center; gap: 8px;
        border-radius: 999px; padding: 11px 22px;
        font-size: 14px; font-weight: 500; text-decoration: none;
        border: 1px solid transparent;
        transition: transform 0.2s var(--ease), filter 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        cursor: pointer;
        white-space: nowrap;
    }
    .btn:active { transform: scale(0.96); }
    .btn-primary {
        background: var(--accent);
        color: var(--surface);
        font-weight: 600;
        box-shadow: 0 1px 0 0 rgba(255,255,255,0.15) inset, 0 8px 20px -10px color-mix(in srgb, var(--accent) 60%, transparent);
    }
    .btn-primary svg { transition: transform 0.25s var(--ease); }
    .btn-primary:hover {
        background: color-mix(in srgb, var(--accent) 88%, black 6%);
        box-shadow: 0 1px 0 0 rgba(255,255,255,0.15) inset, 0 14px 30px -10px color-mix(in srgb, var(--accent) 65%, transparent);
    }
    .btn-primary:hover svg { transform: translateX(3px); }
    .btn-ghost { border-color: var(--border); color: var(--ink); }
    .btn-ghost:hover { background: var(--surface-2); border-color: color-mix(in srgb, var(--ink) 25%, var(--border)); }

    /* ---------- hero ---------- */
    .hero { position: relative; padding: clamp(64px, 11vw, 108px) 0 clamp(48px, 8vw, 80px); overflow: hidden; }

    .glow-orb {
        position: absolute; border-radius: 50%; filter: blur(70px); opacity: 0.55; pointer-events: none;
        background: radial-gradient(circle, var(--accent-soft), transparent 70%);
        top: -18%; right: -8%; width: 560px; height: 560px;
        animation: drift 14s var(--ease) infinite;
    }

    .hero-inner { position: relative; display: grid; gap: clamp(36px, 5vw, 56px); }
    @media (min-width: 900px) { .hero-inner { grid-template-columns: 1.08fr 0.92fr; align-items: center; } }

    h1.hero-title {
        font-family: var(--display);
        font-size: clamp(33px, 6vw, 56px);
        font-weight: 500;
        letter-spacing: -0.01em;
        line-height: 1.08;
        margin: 20px 0 22px;
        text-wrap: balance;
    }
    h1.hero-title em { font-style: italic; font-weight: 500; color: var(--accent); }

    .hero-sub { font-size: clamp(15.5px, 2.2vw, 18px); color: var(--muted); max-width: 46ch; margin: 0 0 30px; }
    .hero-ctas { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
    .hero-note { font-size: 13px; color: var(--muted); }
    .hero-note strong { color: var(--ink); font-weight: 600; }

    /* ---------- hero mockup card ---------- */
    .panel {
        border: 1px solid var(--border);
        background: var(--surface);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 36px 70px -36px color-mix(in srgb, var(--ink) 35%, transparent);
        transition: transform 0.5s var(--ease);
    }
    @media (min-width: 900px) { .panel:hover { transform: translateY(-4px) rotate(-0.4deg); } }

    .panel-head { display: flex; align-items: center; gap: 8px; padding: 14px 18px; border-bottom: 1px solid var(--border); background: var(--surface-2); }
    .panel-head .led { width: 8px; height: 8px; border-radius: 999px; background: var(--good); position: relative; }
    .panel-head .led::after {
        content: ''; position: absolute; inset: -3px; border-radius: 999px; border: 1px solid var(--good);
        animation: pulse-ring 2.2s var(--ease) infinite;
    }
    .panel-head span.label { font-family: var(--mono); font-size: 11px; color: var(--muted); margin-left: 4px; letter-spacing: 0.02em; }

    .panel-body { padding: 20px 18px; }
    .stat-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 16px; }
    .stat { border: 1px solid var(--border); border-radius: 12px; padding: 11px 8px; min-width: 0; background: color-mix(in srgb, var(--surface-2) 40%, transparent); }
    .stat .n { font-family: var(--display); font-variant-numeric: tabular-nums; font-size: clamp(16px, 4vw, 21px); font-weight: 600; }
    .stat .l { font-size: 9.5px; color: var(--muted); margin-top: 3px; text-transform: uppercase; letter-spacing: 0.03em; line-height: 1.3; }

    .feed-row { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-top: 1px dashed var(--border); font-size: 13px; }
    .feed-row:first-of-type { border-top: none; }
    .feed-row .tag { font-family: var(--mono); font-size: 9.5px; font-weight: 600; padding: 3px 7px; border-radius: 5px; text-transform: uppercase; flex-shrink: 0; }
    .tag.wa { background: var(--accent2-soft); color: var(--accent-2); }
    .tag.pix { background: color-mix(in srgb, var(--good) 16%, transparent); color: var(--good); }
    .tag.new { background: var(--accent-soft); color: var(--accent); }
    .feed-row .who { flex: 1; color: var(--ink); min-width: 0; }
    .feed-row .when { color: var(--muted); font-family: var(--mono); font-size: 11px; flex-shrink: 0; }

    /* ---------- marquee ---------- */
    .marquee-band { border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); background: var(--surface); padding: 14px 0; overflow: hidden; }
    .marquee-track {
        display: flex; align-items: center; gap: 20px; width: max-content;
        font-family: var(--display); font-style: italic; font-size: 15px; color: var(--muted);
        animation: marquee 34s linear infinite;
    }
    .marquee-track .sep { color: var(--accent); font-style: normal; font-family: var(--mono); font-size: 10px; }

    /* ---------- sections ---------- */
    section { padding: clamp(52px, 8vw, 80px) 0; }
    section.tight { padding: clamp(44px, 6vw, 60px) 0; }
    .section-head { margin-bottom: 42px; max-width: 60ch; }
    h2.section-title {
        font-family: var(--display); font-size: clamp(26px, 4vw, 36px); font-weight: 500;
        letter-spacing: -0.005em; margin: 14px 0 12px; text-wrap: balance;
    }
    .section-sub { color: var(--muted); font-size: 16px; }

    /* verticals */
    .verticals { display: grid; gap: 16px; grid-template-columns: 1fr; }
    @media (min-width: 760px) { .verticals { grid-template-columns: repeat(3, 1fr); } }

    .vcard { border: 1px solid var(--border); border-radius: 16px; padding: 24px; background: var(--surface); }
    .vcard .icon {
        width: 40px; height: 40px; border-radius: 11px; display: flex; align-items: center; justify-content: center;
        margin-bottom: 16px; transition: transform 0.35s var(--ease);
    }
    .vcard:hover .icon { transform: scale(1.08) rotate(-3deg); }
    .vcard .icon svg { width: 19px; height: 19px; }
    .vcard h3 { font-family: var(--display); font-weight: 500; font-size: 18px; margin: 0 0 7px; }
    .vcard p { font-size: 13.5px; color: var(--muted); margin: 0; }
    .vcard .modules { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 14px; }
    .vcard .modules span { font-family: var(--mono); font-size: 10px; color: var(--muted); border: 1px solid var(--border); border-radius: 999px; padding: 3px 10px; }

    /* features grid */
    .features { display: grid; gap: 1px; background: var(--border); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; grid-template-columns: 1fr; }
    @media (min-width: 700px) { .features { grid-template-columns: repeat(2, 1fr); } }
    @media (min-width: 1000px) { .features { grid-template-columns: repeat(3, 1fr); } }
    .feature { background: var(--surface); padding: 26px; transition: background-color 0.3s ease; }
    .feature:hover { background: var(--surface-2); }
    .feature .icon {
        width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center;
        margin-bottom: 15px; transition: transform 0.35s var(--ease);
    }
    .feature:hover .icon { transform: scale(1.08) rotate(-3deg); }
    .feature .icon svg { width: 17px; height: 17px; }
    .feature h3 { font-family: var(--display); font-weight: 500; font-size: 16.5px; margin: 0 0 7px; }
    .feature p { font-size: 13.5px; color: var(--muted); margin: 0; line-height: 1.6; }

    /* pricing */
    .price-band { border: 1px solid var(--border); border-radius: 20px; background: var(--surface); overflow: hidden; }
    .price-base { padding: clamp(24px, 5vw, 34px); border-bottom: 1px solid var(--border); display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 12px; }
    .price-base .amount { font-family: var(--display); font-size: clamp(27px, 5vw, 34px); font-weight: 500; }
    .price-base .amount span { font-family: var(--mono); font-size: 13px; font-weight: 500; color: var(--muted); margin-left: 4px; }
    .price-included { font-size: 13px; color: var(--muted); max-width: 42ch; }
    .price-modules { display: grid; grid-template-columns: 1fr; }
    @media (min-width: 700px) { .price-modules { grid-template-columns: repeat(2, 1fr); } }
    .price-row {
        display: flex; align-items: center; justify-content: space-between; gap: 16px;
        padding: 17px clamp(20px, 5vw, 34px); border-bottom: 1px solid var(--border);
        transition: background-color 0.25s ease;
    }
    .price-row:hover { background: var(--surface-2); }
    .price-row:nth-last-child(-n+2) { border-bottom: none; }
    @media (max-width: 699px) {
        .price-row:nth-last-child(-n+2) { border-bottom: 1px solid var(--border); }
        .price-row:last-child { border-bottom: none; }
    }
    .price-row .name { font-size: 14.5px; font-weight: 500; }
    .price-row .desc { font-size: 12.5px; color: var(--muted); margin-top: 2px; }
    .price-row .cost { font-family: var(--mono); font-size: 13.5px; font-weight: 600; color: var(--accent-2); white-space: nowrap; }
    .price-row .cost.included { color: var(--good); }

    /* how it works */
    .steps { display: grid; gap: 30px; }
    @media (min-width: 760px) { .steps { grid-template-columns: repeat(3, 1fr); } }
    .step { position: relative; padding-top: 8px; }
    .step .num {
        font-family: var(--display); font-style: italic; font-size: 16px; font-weight: 600; color: var(--surface);
        background: var(--accent);
        width: 32px; height: 32px; border-radius: 999px;
        display: flex; align-items: center; justify-content: center; margin-bottom: 16px;
        transition: transform 0.35s var(--ease);
    }
    .step:hover .num { transform: scale(1.12); }
    .step h3 { font-family: var(--display); font-weight: 500; font-size: 17px; margin: 0 0 7px; }
    .step p { font-size: 13.5px; color: var(--muted); margin: 0; }

    /* custom section */
    .custom-band {
        border: 1px solid var(--border); border-radius: 20px; padding: clamp(30px, 6vw, 44px);
        background: var(--surface-2);
        display: grid; gap: 26px;
    }
    @media (min-width: 760px) { .custom-band { grid-template-columns: 1.3fr 0.7fr; align-items: center; padding: 50px; } }
    .custom-band h2 { font-family: var(--display); font-size: clamp(23px, 3.6vw, 30px); font-weight: 500; margin: 0 0 11px; letter-spacing: -0.005em; }
    .custom-band p { color: var(--muted); font-size: 14.5px; max-width: 52ch; margin: 0; }

    /* footer */
    footer.site { border-top: 1px solid var(--border); padding: 42px 0; }
    .foot-row { display: flex; flex-direction: column; gap: 16px; font-size: 13px; color: var(--muted); }
    @media (min-width: 700px) { .foot-row { flex-direction: row; align-items: center; justify-content: space-between; } }
    .foot-row a { text-decoration: none; }
    .foot-row a:hover { color: var(--ink); }
</style>
</head>
<body>

<header class="site">
    <div class="wrap site-nav">
        <a href="#" class="brand">
            <span class="mark">L</span>
            LSHubs
        </a>
        <nav>
            <a href="#produto">Produto</a>
            <a href="#modulos">Módulos e preço</a>
            <a href="#como-funciona">Como funciona</a>
            <a href="#sob-medida">Sistemas sob medida</a>
        </nav>
        <a href="{{ route('signup') }}" class="btn btn-primary shine">
            Criar conta grátis
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25 21 12m0 0-3.75 3.75M21 12H3" />
            </svg>
        </a>
    </div>
</header>

<section class="hero">
    <div class="glow-orb" aria-hidden="true"></div>
    <div class="wrap hero-inner">
        <div>
            <span class="eyebrow fade-up"><span class="dot"></span>LSHubs, por LewSoft</span>
            <h1 class="hero-title fade-up" style="animation-delay: 60ms;">Seu negócio de serviço, rodando <em>sozinho</em> enquanto você atende.</h1>
            <p class="hero-sub fade-up" style="animation-delay: 120ms;">Cliente agenda o próprio horário, a cobrança de PIX/boleto sai sozinha e o WhatsApp avisa tudo — confirmação, lembrete, remarcação. Você escolhe só os módulos que o seu negócio usa.</p>
            <div class="hero-ctas fade-up" style="animation-delay: 180ms;">
                <a href="{{ route('signup') }}" class="btn btn-primary shine">
                    Criar conta grátis &middot; 14 dias
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25 21 12m0 0-3.75 3.75M21 12H3" />
                    </svg>
                </a>
                <a href="#produto" class="btn btn-ghost">Ver o que o sistema faz</a>
            </div>
            <p class="hero-note fade-up" style="animation-delay: 220ms;">Sem cartão pra testar. Depois, a partir de <strong>R$ 59,90/mês</strong>.</p>
        </div>

        <div class="panel fade-up" style="animation-delay: 260ms;">
            <div class="panel-head">
                <span class="led"></span>
                <span class="label">HUB DIGITAL &middot; SALÃO BELLA</span>
            </div>
            <div class="panel-body">
                <div class="stat-row">
                    <div class="stat">
                        <div class="n">128</div>
                        <div class="l">Clientes</div>
                    </div>
                    <div class="stat">
                        <div class="n">34</div>
                        <div class="l">Agend. / mês</div>
                    </div>
                    <div class="stat">
                        <div class="n">0</div>
                        <div class="l">Atrasados</div>
                    </div>
                </div>
                <div class="feed-row">
                    <span class="tag new">AGENDA</span>
                    <span class="who">Corte + barba confirmado às 14h30</span>
                    <span class="when">agora</span>
                </div>
                <div class="feed-row">
                    <span class="tag wa">WHATS</span>
                    <span class="who">Confirmação enviada automaticamente</span>
                    <span class="when">agora</span>
                </div>
                <div class="feed-row">
                    <span class="tag pix">PIX</span>
                    <span class="who">Maria Souza pagou a mensalidade</span>
                    <span class="when">08:14</span>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="marquee-band" aria-hidden="true">
    <div class="marquee-track">
        @for ($i = 0; $i < 2; $i++)
            <span>Salões de beleza</span><span class="sep">&#9670;</span>
            <span>Barbearias</span><span class="sep">&#9670;</span>
            <span>Oficinas mecânicas</span><span class="sep">&#9670;</span>
            <span>Clínicas e consultórios</span><span class="sep">&#9670;</span>
            <span>Estúdios de estética</span><span class="sep">&#9670;</span>
            <span>Prestadores de serviço em geral</span><span class="sep">&#9670;</span>
        @endfor
    </div>
</div>

<section id="produto" class="tight">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="eyebrow"><span class="dot"></span>Pra quem é</span>
            <h2 class="section-title">Feito pra quem vive de atender cliente.</h2>
            <p class="section-sub">Cada tipo de negócio usa o LSHubs de um jeito — por isso os módulos ligados no seu Hub não são os mesmos de um salão, uma oficina ou uma clínica.</p>
        </div>

        <div class="verticals">
            <div class="vcard lift reveal">
                <div class="icon" style="background: var(--accent-soft); color: var(--accent);">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>
                </div>
                <h3>Salões e barbearias</h3>
                <p>Cliente marca o próprio horário com o profissional certo, sem grupo de WhatsApp lotado.</p>
                <div class="modules"><span>Agendamento</span></div>
            </div>
            <div class="vcard lift reveal" style="animation-delay: 90ms;">
                <div class="icon" style="background: var(--accent2-soft); color: var(--accent-2);">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" /></svg>
                </div>
                <h3>Clínicas e consultórios</h3>
                <p>Agenda por profissional, contrato em PDF e histórico de atendimento por cliente.</p>
                <div class="modules"><span>Agendamento</span><span>Ordens de Serviço</span><span>Contrato</span></div>
            </div>
            <div class="vcard lift reveal" style="animation-delay: 180ms;">
                <div class="icon" style="background: var(--accent-soft); color: var(--accent);">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.976-2.976-2.454.276-3.716a4.5 4.5 0 0 0-6.336 4.486c.049.68.088 1.294-.14 1.744" /></svg>
                </div>
                <h3>Oficinas mecânicas</h3>
                <p>Ordem de serviço com anexo, orçamento formatado e cobrança que não deixa passar.</p>
                <div class="modules"><span>Cobranças</span><span>Ordens de Serviço</span></div>
            </div>
        </div>
    </div>
</section>

<section>
    <div class="wrap">
        <div class="section-head reveal">
            <span class="eyebrow"><span class="dot"></span>O que o LSHubs faz</span>
            <h2 class="section-title">Um painel. Nada de sistema espalhado em três apps.</h2>
        </div>

        <div class="features reveal">
            <div class="feature">
                <div class="icon" style="background: var(--accent-soft); color: var(--accent);">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                </div>
                <h3>Agendamento online</h3>
                <p>Cliente escolhe serviço, profissional e horário livre sozinho — confirma na hora, sem você aprovar nada.</p>
            </div>
            <div class="feature">
                <div class="icon" style="background: var(--accent2-soft); color: var(--accent-2);">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.75 3.5a.75.75 0 0 1 1.014-.7l16.5 6.5a.75.75 0 0 1 0 1.4l-16.5 6.5a.75.75 0 0 1-1.014-.7v-4.882l9.582-1.618-9.582-1.618V3.5Z" /></svg>
                </div>
                <h3>WhatsApp automático</h3>
                <p>Confirma agendamento, avisa remarcação e lembra cobrança perto do vencimento — sem você digitar nada.</p>
            </div>
            <div class="feature">
                <div class="icon" style="background: var(--accent-soft); color: var(--accent);">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" /></svg>
                </div>
                <h3>Hub Digital próprio</h3>
                <p>Uma página com a cara da sua empresa: botões pra agendar, WhatsApp, endereço e área do cliente.</p>
            </div>
            <div class="feature">
                <div class="icon" style="background: var(--accent2-soft); color: var(--accent-2);">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.63M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                </div>
                <h3>Clientes e Ordens de Serviço</h3>
                <p>Cadastro completo, contrato em PDF e histórico de cada visita ou atendimento.</p>
            </div>
            <div class="feature">
                <div class="icon" style="background: color-mix(in srgb, var(--good) 14%, transparent); color: var(--good);">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3M3.75 4.5h16.5a1.5 1.5 0 0 1 1.5 1.5v12a1.5 1.5 0 0 1-1.5 1.5H3.75a1.5 1.5 0 0 1-1.5-1.5V6a1.5 1.5 0 0 1 1.5-1.5Z" /></svg>
                </div>
                <h3>Cobrança com PIX e boleto</h3>
                <p>Gera cobrança de verdade, com juros e multa configuráveis, e baixa automática quando o cliente paga.</p>
            </div>
            <div class="feature">
                <div class="icon" style="background: var(--accent-soft); color: var(--accent);">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                </div>
                <h3>Orçamento em PDF</h3>
                <p>Monta o orçamento com os itens e gera um PDF pronto, no papel timbrado da sua empresa.</p>
            </div>
        </div>
    </div>
</section>

<section id="modulos" class="tight">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="eyebrow"><span class="dot"></span>Módulos e preço</span>
            <h2 class="section-title">Um preço base. Você liga só o que vai usar.</h2>
            <p class="section-sub">No cadastro, você diz que tipo de negócio tem e o sistema já sugere os módulos certos — mas pode ajustar antes de criar a conta.</p>
        </div>

        <div class="price-band reveal">
            <div class="price-base">
                <div>
                    <div class="amount">R$ {{ number_format(config('modules.base_price'), 2, ',', '.') }}<span>/ mês</span></div>
                    <div class="price-included">Inclui Hub Digital e cadastro de clientes. Trial de 14 dias grátis pra testar antes de pagar qualquer coisa.</div>
                </div>
            </div>
            <div class="price-modules">
                @foreach (config('modules.catalog') as $module)
                    <div class="price-row">
                        <div>
                            <div class="name">{{ $module['label'] }}</div>
                            <div class="desc">{{ $module['description'] }}</div>
                        </div>
                        @if ($module['price'] > 0)
                            <div class="cost">+ R$ {{ number_format($module['price'], 2, ',', '.') }}</div>
                        @else
                            <div class="cost included">incluso</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section id="como-funciona" class="tight">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="eyebrow"><span class="dot"></span>Como funciona</span>
            <h2 class="section-title">Do cadastro ao primeiro agendamento, em 3 passos.</h2>
        </div>

        <div class="steps">
            <div class="step reveal">
                <div class="num">1</div>
                <h3>Diz que negócio você tem</h3>
                <p>Salão, oficina, clínica ou outro — o sistema já sugere os módulos certos, e você ajusta se quiser.</p>
            </div>
            <div class="step reveal" style="animation-delay: 90ms;">
                <div class="num">2</div>
                <h3>Configura sua loja</h3>
                <p>Sobe seu logo, escolhe as cores e liga os botões do seu Hub Digital — inclusive o de Agendamento.</p>
            </div>
            <div class="step reveal" style="animation-delay: 180ms;">
                <div class="num">3</div>
                <h3>Cliente já pode marcar</h3>
                <p>Ele agenda, o WhatsApp confirma sozinho, e a cobrança sai automática quando chegar a hora.</p>
            </div>
        </div>
    </div>
</section>

<section id="sob-medida">
    <div class="wrap">
        <div class="custom-band reveal">
            <div>
                <span class="eyebrow"><span class="dot"></span>LewSoft</span>
                <h2>Precisa de algo diferente do LSHubs?</h2>
                <p>A LewSoft também constrói sistemas sob medida — do zero, do jeito que o seu negócio realmente funciona, não do jeito que um sistema pronto obriga.</p>
            </div>
            <div>
                <a href="mailto:leosouzadevs@gmail.com?subject=Quero%20um%20sistema%20sob%20medida" class="btn btn-primary shine">Conversar sobre o meu projeto</a>
            </div>
        </div>
    </div>
</section>

<footer class="site">
    <div class="wrap foot-row">
        <div class="brand" style="font-size: 13px;">
            <span class="mark" style="width:19px;height:19px;font-size:11px;">L</span>
            LewSoft &middot; &copy; {{ now()->year }}
        </div>
        <div>
            <a href="mailto:leosouzadevs@gmail.com">leosouzadevs@gmail.com</a>
        </div>
    </div>
</footer>

<script>
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in-view');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

        document.querySelectorAll('.reveal').forEach(function (el, i) {
            el.style.animationDelay = el.style.animationDelay || (Math.min(i % 3, 2) * 80) + 'ms';
            observer.observe(el);
        });
    } else {
        document.querySelectorAll('.reveal').forEach(function (el) { el.style.opacity = 1; });
    }
</script>

</body>
</html>
