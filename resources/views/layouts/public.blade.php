<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <link rel="icon" type="image/png" sizes="32x32" href="/img/brand/favicon-32.png?v=2">
    <link rel="apple-touch-icon" href="/img/brand/apple-touch-icon.png?v=3">
    <title>{{ $title ?? 'LSHubs' }}</title>
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{-- Mesmo "jeito" da página principal (lshubs.com): fonte, fundo vivo e o aparelho de vitrine. --}}
    <style>
        body.lp { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        .lp-grad { background: linear-gradient(100deg, #059669 0%, #10b981 35%, #0ea5e9 70%, #6366f1 100%); -webkit-background-clip: text; background-clip: text; color: transparent; background-size: 200% auto; animation: lp-shine 8s linear infinite; }
        @keyframes lp-shine { to { background-position: 200% center; } }
        @keyframes lp-blob { 0%,100% { transform: translate(0,0) scale(1); } 33% { transform: translate(40px,-30px) scale(1.08); } 66% { transform: translate(-30px,25px) scale(0.95); } }
        .lp-blob { animation: lp-blob 18s ease-in-out infinite; }
        @keyframes lp-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
        .lp-float { animation: lp-float 6s ease-in-out infinite; }
        .lp-device { position: relative; height: fit-content; border-radius: 2.75rem; padding: 7px; background: linear-gradient(150deg, #334155 0%, #0f172a 35%, #020617 100%); box-shadow: 0 0 0 1px rgba(15,23,42,.10), 0 45px 80px -32px rgba(15,23,42,.55), inset 0 0 0 1.5px rgba(255,255,255,.14); }
        .lp-screen { position: relative; display: flex; flex-direction: column; overflow: hidden; border-radius: 2.25rem; background: #f3f4f6; aspect-ratio: 739 / 1500; isolation: isolate; }
        .lp-status { position: relative; flex: none; height: 6%; display: flex; align-items: center; justify-content: space-between; padding: 0 9% 0 10%; color: #0f172a; font: 700 11px/1 -apple-system, 'Plus Jakarta Sans', system-ui, sans-serif; overflow: hidden; }
        .lp-status-bg { position: absolute; inset: -40% -10%; z-index: -1; background-size: 100% auto; background-position: center top; transform: scaleY(-1); filter: blur(10px) saturate(1.1); }
        .lp-island { position: absolute; left: 50%; top: 50%; width: 31%; height: 62%; transform: translate(-50%, -50%); border-radius: 999px; background: #020617; }
        .lp-icons { display: flex; align-items: center; gap: 4px; }
        .lp-icons svg { height: .8em; width: auto; }
        .lp-shot { display: block; width: 100%; flex: 1; min-height: 0; object-fit: cover; object-position: top; }
        @media (prefers-reduced-motion: reduce) { .lp-blob, .lp-float, .lp-grad { animation: none; } }
    </style>
</head>
<body class="lp min-h-screen overflow-x-hidden bg-[#f7f8fb] text-slate-900 antialiased">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
        <div class="lp-blob absolute -left-32 -top-40 h-[34rem] w-[34rem] rounded-full opacity-40 blur-3xl" style="background: radial-gradient(circle, #6ee7b7, transparent 65%);"></div>
        <div class="lp-blob absolute -right-40 top-20 h-[32rem] w-[32rem] rounded-full opacity-35 blur-3xl" style="background: radial-gradient(circle, #7dd3fc, transparent 65%); animation-delay: -6s;"></div>
        <div class="lp-blob absolute left-1/3 top-[60%] h-[28rem] w-[28rem] rounded-full opacity-25 blur-3xl" style="background: radial-gradient(circle, #c4b5fd, transparent 65%); animation-delay: -12s;"></div>
    </div>
    {{ $slot }}
    @livewireScripts
</body>
</html>
