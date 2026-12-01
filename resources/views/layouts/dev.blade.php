<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <title>{{ $title ?? 'Painel' }} — Painel LSHubs</title>
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    {{-- App do painel: "Adicionar à tela inicial" abre direto aqui --}}
    <link rel="manifest" href="/painel.webmanifest?v=1">
    <meta name="theme-color" content="#1d9e75">
    <link rel="icon" type="image/png" sizes="32x32" href="/img/brand/favicon-32.png?v=2">
    <link rel="apple-touch-icon" href="/img/painel/apple-touch-icon.png?v=1">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="LSHubs">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        /* Mesma camada visual do painel do lojista (layouts/admin). */
        body.dev-ui { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        .dev-main h1.text-2xl, .dev-main h1.text-xl { font-size: 26px; line-height: 1.15; font-weight: 800; letter-spacing: -0.02em; }
        .dev-main h2.text-sm.font-semibold, .dev-main h2.text-\[15px\] { font-weight: 800; }
        .dev-main .max-w-lg { max-width: 44rem; }
        .dev-main .rounded-2xl.bg-white { border-radius: 1.5rem; box-shadow: var(--tw-ring-shadow, 0 0 #0000), 0 8px 24px -18px rgba(15, 23, 42, 0.28); }
        .dev-main input[type="checkbox"], .dev-main input[type="radio"] { accent-color: #10b981; }
        .dev-main input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="color"])[class*="bg-slate-50"],
        .dev-main input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="color"])[class*="bg-neutral-50"],
        .dev-main textarea[class*="bg-slate-50"], .dev-main textarea[class*="bg-neutral-50"],
        .dev-main select[class*="bg-slate-50"], .dev-main select[class*="bg-neutral-50"] {
            border-radius: 0.875rem; min-height: 2.75rem; transition: box-shadow .15s, background-color .15s;
        }
        .dev-main input[class*="bg-slate-50"]:focus, .dev-main input[class*="bg-neutral-50"]:focus,
        .dev-main textarea[class*="bg-slate-50"]:focus, .dev-main textarea[class*="bg-neutral-50"]:focus,
        .dev-main select[class*="bg-slate-50"]:focus, .dev-main select[class*="bg-neutral-50"]:focus {
            background-color: #fff; box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.45); outline: none;
        }
        .dev-main [class*="bg-[#1f9e6b]"] { font-weight: 700; }
        /* Envio de arquivo: botão de verdade no lugar do "Choose File" do navegador */
        .dev-main input[type="file"] { font-size: 13px; color: #64748b; max-width: 100%; }
        .dev-main input[type="file"]::file-selector-button {
            margin-right: .75rem; border: 0; border-radius: 9999px; padding: .5rem 1rem; cursor: pointer;
            background: #ecfdf5; color: #047857; font-weight: 700; font-family: inherit; font-size: 13px; transition: background .15s;
        }
        .dev-main input[type="file"]::file-selector-button:hover { background: #d1fae5; }
    </style>
    <script>
        if ('serviceWorker' in navigator) { window.addEventListener('load', () => navigator.serviceWorker.register('/painel-sw.js', { scope: '/' }).catch(() => {})); }
    </script>
</head>
<body class="dev-ui text-neutral-900 antialiased" style="background-color: #f7f8fb; min-height: 100vh;">
    <div class="min-h-screen lg:flex" x-data="{ sidebarOpen: false }">
        @auth('dev')
            @php
                $fila = \App\Models\Prospect::filaDoDiaCount();
                $problemas = \App\Models\SupportReport::openCount();
                $navItems = [
                    ['route' => 'dev.dashboard', 'group' => '', 'label' => 'Visão geral', 'icon' => 'chart'],
                    ['route' => 'dev.tenants.index', 'group' => '', 'label' => 'Lojistas', 'icon' => 'building', 'activeOn' => 'dev.tenants.*'],
                    ['route' => 'dev.problemas.index', 'group' => '', 'label' => 'Problemas relatados', 'icon' => 'flag', 'activeOn' => 'dev.problemas.*', 'badge' => $problemas, 'badgeTone' => 'red'],
                    ['route' => 'dev.prospeccao.dashboard', 'group' => 'Prospecção', 'label' => 'Resumo', 'icon' => 'target', 'activeOn' => 'dev.prospeccao.dashboard'],
                    ['route' => 'dev.prospeccao.fila', 'group' => 'Prospecção', 'label' => 'Fila do dia', 'icon' => 'inbox', 'activeOn' => 'dev.prospeccao.fila', 'badge' => $fila],
                    ['route' => 'dev.prospeccao.pipeline', 'group' => 'Prospecção', 'label' => 'Funil', 'icon' => 'funnel', 'activeOn' => 'dev.prospeccao.pipeline'],
                    ['route' => 'dev.prospeccao.prospects.index', 'group' => 'Prospecção', 'label' => 'Prospects', 'icon' => 'users', 'activeOn' => 'dev.prospeccao.prospects.*'],
                    ['route' => 'dev.prospeccao.templates.index', 'group' => 'Prospecção', 'label' => 'Templates', 'icon' => 'template', 'activeOn' => 'dev.prospeccao.templates.*'],
                    ['route' => 'dev.prospeccao.roteiro', 'group' => 'Prospecção', 'label' => 'Roteiro presencial', 'icon' => 'script', 'activeOn' => 'dev.prospeccao.roteiro'],
                ];
                $bottomNav = [
                    ['dev.dashboard', 'dev.dashboard', 'Início', 'chart', 0],
                    ['dev.tenants.index', 'dev.tenants.*', 'Lojistas', 'building', 0],
                    ['dev.prospeccao.fila', 'dev.prospeccao.fila', 'Fila', 'inbox', $fila],
                    ['dev.prospeccao.prospects.index', 'dev.prospeccao.prospects.*', 'Prospects', 'users', 0],
                ];
                $devUser = \Illuminate\Support\Facades\Auth::guard('dev')->user();
            @endphp

            {{-- Barra do topo (celular) --}}
            <div class="lg:hidden sticky top-0 z-30 flex items-center gap-3 px-4 py-3 border-b border-neutral-200/70 bg-white/95 backdrop-blur">
                <img src="/img/brand/ls-icon-128.png" alt="LSHubs" class="h-8 w-8 rounded-lg shrink-0">
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-bold leading-tight">LSHubs</div>
                    <div class="text-[10.5px] font-semibold uppercase tracking-wide text-neutral-400">Painel interno</div>
                </div>
            </div>

            {{-- Barra de baixo (celular) --}}
            <nav class="lg:hidden fixed inset-x-0 bottom-0 z-30 border-t border-neutral-200/80 bg-white/95 backdrop-blur" style="padding-bottom: env(safe-area-inset-bottom);" aria-label="Atalhos">
                <div class="mx-auto grid max-w-md grid-cols-5">
                    @foreach ($bottomNav as [$bnRoute, $bnActive, $bnLabel, $bnIcon, $bnBadge])
                        @php
                            $bnOn = request()->routeIs($bnActive);
                            $item = ['icon' => $bnIcon];
                        @endphp
                        <a href="{{ route($bnRoute) }}" @class(['relative flex flex-col items-center gap-0.5 pb-2 pt-2.5 text-[10.5px] font-semibold transition', 'text-[#0d7a5f]' => $bnOn, 'text-neutral-500' => ! $bnOn])>
                            <span class="[&_svg]:h-6 [&_svg]:w-6">
                                @switch($item['icon'])
                                    @case('chart')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v16.5A1.5 1.5 0 0 0 4.5 21H21M7.5 15.75V18M11.25 12.75V18M15 9.75V18M18.75 6v12" />
                                        </svg>
                                        @break
                                    @case('building')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h9a1.5 1.5 0 0 1 1.5 1.5V21H4.5V4.5A1.5 1.5 0 0 1 6 3Zm3 4.5h.008v.008H9V7.5Zm0 3.75h.008v.008H9v-.008Zm0 3.75h.008v.008H9V15Zm3.75-7.5h.008v.008h-.008V7.5Zm0 3.75h.008v.008h-.008v-.008Zm0 3.75h.008v.008h-.008V15ZM19.5 21V9.75a1.5 1.5 0 0 0-1.5-1.5h-3v.75" />
                                        </svg>
                                        @break
                                    @case('target')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <circle cx="12" cy="12" r="8.25" />
                                            <circle cx="12" cy="12" r="4.5" />
                                            <circle cx="12" cy="12" r="0.75" fill="currentColor" />
                                        </svg>
                                        @break
                                    @case('inbox')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h4.5l1.5 3h4.5l1.5-3h4.5M3.75 12 5.4 5.4A1.5 1.5 0 0 1 6.85 4.25h10.3a1.5 1.5 0 0 1 1.45 1.15L20.25 12M3.75 12v6a1.5 1.5 0 0 0 1.5 1.5h13.5a1.5 1.5 0 0 0 1.5-1.5v-6" />
                                        </svg>
                                        @break
                                    @case('users')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.63M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                        </svg>
                                        @break
                                    @case('template')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5m-16.5 4.5h16.5m-16.5 4.5h9m-9 4.5h5.25" />
                                        </svg>
                                        @break
                                    @case('flag')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                                        </svg>
                                        @break
                                    @case('funnel')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5l-6 8.25v5.25l-4.5 1.5v-6.75l-6-8.25Z" />
                                        </svg>
                                        @break
                                    @case('script')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                                        </svg>
                                @endswitch
                            </span>
                            @if ($bnBadge)
                                <span class="absolute left-1/2 top-1 ml-2 flex h-[17px] min-w-[17px] items-center justify-center rounded-full bg-amber-500 px-1 text-[10px] font-bold text-white ring-2 ring-white">{{ $bnBadge > 99 ? '99+' : $bnBadge }}</span>
                            @endif
                            {{ $bnLabel }}
                        </a>
                    @endforeach
                    <button type="button" @click="sidebarOpen = true" class="flex flex-col items-center gap-0.5 pb-2 pt-2.5 text-[10.5px] font-semibold text-neutral-500">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                        Mais
                    </button>
                </div>
            </nav>

            {{-- Fundo escurecido atrás do menu (celular) --}}
            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 class="lg:hidden fixed inset-0 z-40 bg-black/50"></div>

            <aside class="w-72 lg:w-64 shrink-0 flex flex-col fixed inset-y-0 left-0 z-50 -translate-x-full transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
                   style="background-color: #ffffff; box-shadow: inset -1px 0 0 0 #ece9e2;"
                   :class="sidebarOpen && '!translate-x-0'">
                <div class="p-5 flex items-center justify-between gap-2" style="box-shadow: inset 0 -1px 0 0 #ece9e2;">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="/img/brand/ls-icon-128.png" alt="LSHubs" class="h-10 w-10 rounded-xl shrink-0">
                        <div class="min-w-0">
                            <div class="text-sm font-bold truncate">LSHubs</div>
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Painel interno</div>
                        </div>
                    </div>
                    <button type="button" @click="sidebarOpen = false" class="lg:hidden shrink-0 p-1.5 text-neutral-400 hover:text-neutral-900 transition" aria-label="Fechar menu">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <nav class="flex-1 p-3 space-y-0.5 overflow-y-auto">
                    @foreach ($navItems as $item)
                        @if ($item['group'] !== '' && ($loop->first || $navItems[$loop->index - 1]['group'] !== $item['group']))
                            <div class="px-3 pt-5 pb-1.5 text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-neutral-400">{{ $item['group'] }}</div>
                        @endif
                        @php
                            $active = request()->routeIs($item['activeOn'] ?? $item['route']);
                        @endphp
                        <a href="{{ route($item['route']) }}" @click="sidebarOpen = false"
                           @class([
                               'relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                               'text-neutral-900' => $active,
                               'text-neutral-500 hover:bg-neutral-50 hover:text-neutral-900' => ! $active,
                           ])
                           style="{{ $active ? 'background-color: #eef6f2;' : '' }}">
                            @if ($active)
                                <span class="absolute left-0 top-1/2 -translate-y-1/2 h-4 w-[3px] rounded-full" style="background-color: #0d7a5f;"></span>
                            @endif
                            <span class="shrink-0" style="{{ $active ? 'color: #0d7a5f;' : '' }}">
                                @switch($item['icon'])
                                    @case('chart')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v16.5A1.5 1.5 0 0 0 4.5 21H21M7.5 15.75V18M11.25 12.75V18M15 9.75V18M18.75 6v12" />
                                        </svg>
                                        @break
                                    @case('building')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h9a1.5 1.5 0 0 1 1.5 1.5V21H4.5V4.5A1.5 1.5 0 0 1 6 3Zm3 4.5h.008v.008H9V7.5Zm0 3.75h.008v.008H9v-.008Zm0 3.75h.008v.008H9V15Zm3.75-7.5h.008v.008h-.008V7.5Zm0 3.75h.008v.008h-.008v-.008Zm0 3.75h.008v.008h-.008V15ZM19.5 21V9.75a1.5 1.5 0 0 0-1.5-1.5h-3v.75" />
                                        </svg>
                                        @break
                                    @case('target')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <circle cx="12" cy="12" r="8.25" />
                                            <circle cx="12" cy="12" r="4.5" />
                                            <circle cx="12" cy="12" r="0.75" fill="currentColor" />
                                        </svg>
                                        @break
                                    @case('inbox')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h4.5l1.5 3h4.5l1.5-3h4.5M3.75 12 5.4 5.4A1.5 1.5 0 0 1 6.85 4.25h10.3a1.5 1.5 0 0 1 1.45 1.15L20.25 12M3.75 12v6a1.5 1.5 0 0 0 1.5 1.5h13.5a1.5 1.5 0 0 0 1.5-1.5v-6" />
                                        </svg>
                                        @break
                                    @case('users')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.63M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                        </svg>
                                        @break
                                    @case('template')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5m-16.5 4.5h16.5m-16.5 4.5h9m-9 4.5h5.25" />
                                        </svg>
                                        @break
                                    @case('flag')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                                        </svg>
                                        @break
                                    @case('funnel')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5l-6 8.25v5.25l-4.5 1.5v-6.75l-6-8.25Z" />
                                        </svg>
                                        @break
                                    @case('script')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                                        </svg>
                                @endswitch
                            </span>
                            <span class="flex-1">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span @class(['shrink-0 min-w-[1.25rem] h-5 px-1.5 rounded-full text-[11px] font-bold flex items-center justify-center', 'bg-red-500 text-white' => ($item['badgeTone'] ?? '') === 'red', 'bg-amber-100 text-amber-700' => ($item['badgeTone'] ?? '') !== 'red'])>{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                {{-- Instalar como app --}}
                <div x-data="{
                        prompt: null,
                        installed: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
                        ios: /iphone|ipad|ipod/i.test(navigator.userAgent),
                        help: false,
                        async install() { if (this.prompt) { this.prompt.prompt(); const r = await this.prompt.userChoice; if (r.outcome === 'accepted') this.installed = true; this.prompt = null; } else { this.help = ! this.help; } },
                     }"
                     x-on:beforeinstallprompt.window.prevent="prompt = $event"
                     x-on:appinstalled.window="installed = true"
                     x-show="! installed" class="px-3 pb-2">
                    <button type="button" @click="install()" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition hover:brightness-105" style="background: linear-gradient(120deg, #0d7a5f, #10b981);">
                        <img src="/img/painel/icon-192.png?v=1" alt="" class="h-8 w-8 shrink-0 rounded-lg ring-2 ring-white/40">
                        <span class="min-w-0">
                            <span class="block text-[13px] font-bold text-white">Instalar como app</span>
                            <span class="block text-[11px] text-white/85">Abre direto da tela inicial</span>
                        </span>
                    </button>
                    <div x-show="help" x-cloak x-transition class="mt-2 rounded-xl bg-neutral-50 p-3 text-[12px] leading-relaxed text-neutral-600 ring-1 ring-neutral-200">
                        <template x-if="ios">
                            <span>No iPhone, abra no <b>Safari</b>, toque em <b>Compartilhar</b> (o quadrado com a seta) e depois em <b>Adicionar à Tela de Início</b>.</span>
                        </template>
                        <template x-if="! ios">
                            <span>Abra o menu do navegador (<b>⋮</b>) e toque em <b>Instalar app</b> ou <b>Adicionar à tela inicial</b>.</span>
                        </template>
                    </div>
                </div>

                <div class="p-3" style="box-shadow: inset 0 1px 0 0 #ece9e2;">
                    <div class="flex items-center gap-3 px-3 pb-2 pt-1">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white" style="background-color: #0d7a5f;">{{ mb_strtoupper(mb_substr($devUser?->name ?? '?', 0, 1)) }}</span>
                        <span class="min-w-0 truncate text-xs text-neutral-500">{{ $devUser?->name }}</span>
                    </div>
                    <form method="POST" action="{{ route('dev.logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-neutral-500 hover:bg-red-50 hover:text-red-600 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" /></svg>
                            Sair
                        </button>
                    </form>
                </div>
            </aside>
        @endauth
        <main class="dev-main flex-1 p-4 pb-28 sm:p-6 sm:pb-28 lg:p-8 max-w-6xl min-w-0">
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>
