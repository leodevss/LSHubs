{{--
    Telas de entrada (login, esqueci a senha, nova senha) do painel do
    lojista e do painel da equipe. Tela dividida: à esquerda a marca, à
    direita o formulário. No celular, a marca vira uma faixa no topo.
--}}
@php
    $variant = $variant ?? 'admin';
    $tenant = \App\Support\TenantContext::current();
    $isDev = $variant === 'dev';
    $brandName = $isDev ? 'LSHubs' : ($tenant?->name ?? 'LSHubs');
    $logo = $isDev ? null : $tenant?->logoUrl();
    $headline = $isDev ? 'Painel da equipe LSHubs.' : 'Sua loja inteira, num só lugar.';
    $points = $isDev
        ? ['Lojistas, planos e módulos', 'Prospecção e fila do dia', 'Acesso restrito à equipe']
        : ['Clientes, cobranças e contratos', 'Agenda, pedidos e Hub Digital', 'O Léo cuidando da rotina com você'];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" sizes="32x32" href="/img/brand/favicon-32.png?v=2">
    <link rel="apple-touch-icon" href="/img/brand/apple-touch-icon.png?v=3">
    <title>{{ $title ?? 'Entrar' }} — {{ $brandName }}</title>
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Nunito:wght@800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <meta name="theme-color" content="#08251b">
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        .auth-display { font-family: 'Nunito', ui-rounded, system-ui, sans-serif; letter-spacing: -0.02em; }
        .auth-brand { background: radial-gradient(120% 90% at 0% 0%, #0f5c43 0%, #0a3a2b 38%, #071f17 72%, #04130e 100%); }
        .auth-grid { background-image: linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px); background-size: 44px 44px; mask-image: radial-gradient(80% 70% at 30% 30%, #000 0%, transparent 75%); }
        .auth-input { width: 100%; height: 3.25rem; border-radius: 1rem; border: 0; background: #f4f6f8; padding: 0 1rem; font-size: 16px; color: #0f172a; box-shadow: inset 0 0 0 1px #e2e8f0; transition: box-shadow .15s, background-color .15s; }
        .auth-input::placeholder { color: #94a3b8; }
        .auth-input:focus { outline: none; background: #fff; box-shadow: inset 0 0 0 1px #1f9e6b, 0 0 0 4px rgba(31,158,107,.14); }
        .auth-label { display: block; margin-bottom: .5rem; font-size: 13px; font-weight: 700; color: #334155; }
        .auth-btn { display: inline-flex; width: 100%; height: 3.25rem; align-items: center; justify-content: center; gap: .5rem; border-radius: 1rem; background: #1f9e6b; color: #fff; font-weight: 800; font-size: 15px; box-shadow: 0 12px 24px -12px rgba(15,92,67,.7); transition: background-color .15s, transform .1s; }
        .auth-btn:hover { background: #188a5e; }
        .auth-btn:active { transform: scale(.985); }
        .auth-btn:disabled { opacity: .6; }
    </style>
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">
        {{-- Marca --}}
        <aside class="auth-brand relative overflow-hidden text-white lg:min-h-screen">
            <div class="auth-grid pointer-events-none absolute inset-0"></div>
            <div class="pointer-events-none absolute -right-24 -bottom-24 h-80 w-80 rounded-full bg-emerald-400/20 blur-3xl"></div>

            <div class="relative flex h-full flex-col px-6 pb-10 pt-8 sm:px-10 lg:px-14 lg:py-12">
                <div class="flex items-center gap-3">
                    @if ($isDev)
                        <img src="/img/brand/ls-icon-128.png" alt="LSHubs" class="h-11 w-11 rounded-2xl">
                    @elseif ($logo)
                        <img src="{{ $logo }}" alt="" class="h-11 w-11 rounded-2xl object-cover ring-1 ring-white/15">
                    @else
                        <span class="auth-display flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-lg text-white ring-1 ring-white/15">{{ mb_strtoupper(mb_substr($brandName, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0">
                        <div class="truncate text-[15px] font-extrabold">{{ $brandName }}</div>
                        <div class="text-[12px] font-semibold text-white/50">{{ $isDev ? 'Equipe' : 'Painel do lojista' }}</div>
                    </div>
                </div>

                <div class="mt-8 lg:mt-auto">
                    <h1 class="auth-display max-w-md text-[30px] leading-[1.05] sm:text-[38px] lg:text-[52px]">{{ $headline }}</h1>
                    <ul class="mt-6 hidden space-y-3 lg:block">
                        @foreach ($points as $point)
                            <li class="flex items-center gap-3 text-[15px] font-semibold text-white/75">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-400/15 text-emerald-300">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                </span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                @unless ($isDev)
                    <div class="mt-auto hidden pt-12 lg:block">
                        <div class="flex max-w-sm items-center gap-3 rounded-2xl bg-white/[0.06] p-3.5 ring-1 ring-white/10 backdrop-blur">
                            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-10 w-10 shrink-0 rounded-full">
                            <p class="text-[13px] leading-snug text-white/75"><b class="text-white">Léo</b> · seu assistente<br>Pergunta pra ele o que tem pra hoje.</p>
                        </div>
                    </div>
                @endunless
            </div>
        </aside>

        {{-- Formulário --}}
        <main class="relative -mt-6 rounded-t-[28px] bg-white px-6 pb-12 pt-10 sm:px-10 lg:mt-0 lg:flex lg:items-center lg:justify-center lg:rounded-none lg:py-12">
            <div class="mx-auto w-full max-w-[380px]">
                {{ $slot }}
                <p class="mt-10 flex items-center justify-center gap-1.5 text-[12px] font-medium text-slate-400">
                    <img src="/img/brand/ls-icon-128.png" alt="" class="h-4 w-4 rounded">
                    Conexão segura · LSHubs
                </p>
            </div>
        </main>
    </div>
    @livewireScripts
</body>
</html>
