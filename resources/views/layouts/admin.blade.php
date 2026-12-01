<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <title>{{ $title ?? 'LSHubs' }} — {{ \App\Support\TenantContext::current()?->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        /* Camada visual comum do Admin: deixa as telas antigas no mesmo padrão
           das telas refeitas (títulos, cartões, campos, arquivos), sem precisar
           reescrever cada uma. As telas novas já usam essas mesmas medidas. */
        body.admin-ui { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        .admin-main h1.text-2xl, .admin-main h1.text-xl { font-size: 26px; line-height: 1.15; font-weight: 800; letter-spacing: -0.02em; }
        .admin-main h2.text-sm.font-semibold, .admin-main h2.text-\[15px\] { font-weight: 800; }
        .admin-main .max-w-lg { max-width: 44rem; }
        .admin-main .rounded-2xl.bg-white { border-radius: 1.5rem; box-shadow: 0 8px 24px -18px rgba(15, 23, 42, 0.28); }
        .admin-main input[type="checkbox"], .admin-main input[type="radio"] { accent-color: #10b981; }
        .admin-main input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="color"])[class*="bg-slate-50"],
        .admin-main input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="color"])[class*="bg-neutral-50"],
        .admin-main textarea[class*="bg-slate-50"], .admin-main textarea[class*="bg-neutral-50"],
        .admin-main select[class*="bg-slate-50"], .admin-main select[class*="bg-neutral-50"] {
            border-radius: 0.875rem; min-height: 2.75rem; transition: box-shadow .15s, background-color .15s;
        }
        .admin-main input[class*="bg-slate-50"]:focus, .admin-main input[class*="bg-neutral-50"]:focus,
        .admin-main textarea[class*="bg-slate-50"]:focus, .admin-main textarea[class*="bg-neutral-50"]:focus,
        .admin-main select[class*="bg-slate-50"]:focus, .admin-main select[class*="bg-neutral-50"]:focus {
            background-color: #fff; box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.45); outline: none;
        }
        .admin-main [class*="bg-[#1f9e6b]"] { font-weight: 700; }
        /* Envio de arquivo: botão de verdade no lugar do "Choose File" do navegador */
        .admin-main input[type="file"] { font-size: 13px; color: #64748b; max-width: 100%; }
        .admin-main input[type="file"]::file-selector-button {
            margin-right: .75rem; border: 0; border-radius: 9999px; padding: .5rem 1rem; cursor: pointer;
            background: #ecfdf5; color: #047857; font-weight: 700; font-family: inherit; font-size: 13px; transition: background .15s;
        }
        .admin-main input[type="file"]::file-selector-button:hover { background: #d1fae5; }
    </style>
    {{-- PWA do Léo: "Adicionar à tela inicial" abre direto no assistente --}}
    <link rel="manifest" href="/leo.webmanifest?v=4">
    <meta name="theme-color" content="#1d9e75">
    <link rel="apple-touch-icon" href="/img/leo/apple-touch-icon.png?v=4">
    <link rel="icon" type="image/png" sizes="32x32" href="/img/brand/favicon-32.png?v=2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Léo">
</head>
<body class="admin-ui text-neutral-900 antialiased" style="background-color: #f7f8fb; min-height: 100vh;">
    <div class="relative min-h-screen lg:flex" x-data="{ sidebarOpen: false }">
        @auth('admin')
            @php
                $tenant = \App\Support\TenantContext::current();
                $navItems = [
                    ['route' => 'admin.dashboard', 'group' => '', 'label' => 'Dashboard', 'icon' => 'chart'],
                    ['route' => 'admin.leo', 'group' => '', 'label' => 'Léo, seu assistente', 'icon' => 'leo'],
                    ['route' => 'admin.customers.index', 'group' => 'Atendimento', 'label' => 'Clientes', 'icon' => 'users'],
                    ...($tenant?->hasModule('scheduling') ? [
                        ['route' => 'admin.appointments.index', 'group' => 'Atendimento', 'label' => 'Agendamentos', 'icon' => 'calendar'],
                        ['route' => 'admin.services.index', 'group' => 'Atendimento', 'label' => 'Serviços', 'icon' => 'scissors'],
                        ['route' => 'admin.professionals.index', 'group' => 'Atendimento', 'label' => 'Profissionais', 'icon' => 'badge'],
                    ] : []),
                    ...($tenant?->hasModule('catalog') ? [
                        ['route' => 'admin.products.index', 'group' => 'Vendas', 'label' => 'Produtos', 'icon' => 'shop'],
                        ...($tenant->catalog_show_prices ? [
                            ['route' => 'admin.orders.index', 'group' => 'Vendas', 'label' => 'Pedidos', 'icon' => 'cart'],
                            ['route' => 'admin.delivery-settings.edit', 'group' => 'Vendas', 'label' => 'Entrega', 'icon' => 'truck'],
                        ] : []),
                    ] : []),
                    ...($tenant?->hasModule('service_orders') ? [
                        ['route' => 'admin.service-orders.index', 'group' => 'Atendimento', 'label' => 'Ordens de Serviço', 'icon' => 'clipboard'],
                        ['route' => 'admin.quotes.index', 'group' => 'Atendimento', 'label' => 'Orçamentos', 'icon' => 'document-text'],
                    ] : []),
                    ...($tenant?->hasModule('invoicing') ? [
                        ['route' => 'admin.invoices.index', 'group' => 'Vendas', 'label' => 'Cobranças', 'icon' => 'receipt'],
                    ] : []),
                    ['route' => 'admin.portfolio.index', 'group' => 'Vendas', 'label' => 'Portfólio', 'icon' => 'camera'],
                    ['route' => 'admin.reviews.index', 'group' => 'Vendas', 'label' => 'Avaliações', 'icon' => 'star'],
                    ['route' => 'admin.settings.index', 'group' => 'Conta', 'label' => 'Configurações', 'icon' => 'cog',
                        'active' => ['admin.settings.index', 'admin.asaas.edit', 'admin.whatsapp.edit', 'admin.hub-settings.edit', 'admin.domain.edit', 'admin.modules.edit', 'admin.referrals.index', 'admin.profile.edit']],
                ];
                $groupOrder = ['' => 0, 'Atendimento' => 1, 'Vendas' => 2, 'Conta' => 3];
                $navItems = collect($navItems)->sortBy(fn ($i, $k) => $groupOrder[$i['group']] * 100 + $k)->values()->all();

                // Barra de baixo no celular: o que o lojista mais abre, + "Mais" (abre o menu completo).
                $mainSection = match (true) {
                    (bool) $tenant?->hasModule('scheduling') => ['admin.appointments.index', 'admin.appointments.*', 'Agenda', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
                    $tenant?->hasModule('catalog') && $tenant->catalog_show_prices => ['admin.orders.index', 'admin.orders.*', 'Pedidos', 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z'],
                    (bool) $tenant?->hasModule('invoicing') => ['admin.invoices.index', 'admin.invoices.*', 'Cobranças', 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z'],
                    (bool) $tenant?->hasModule('service_orders') => ['admin.service-orders.index', 'admin.service-orders.*', 'OS', 'M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2Z'],
                    default => ['admin.hub-settings.edit', 'admin.hub-settings.*', 'Hub', 'M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244'],
                };
                $bottomNav = [
                    ['admin.dashboard', 'admin.dashboard', 'Início', 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
                    $mainSection,
                    ['admin.customers.index', 'admin.customers.*', 'Clientes', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.63M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
                    ['admin.leo', 'admin.leo', 'Léo', null],
                ];
            @endphp
            <livewire:admin.notification-bell />

            {{-- Barra de baixo (só no celular; some no Léo, que é um chat de tela cheia) --}}
            @unless (request()->routeIs('admin.leo'))
            <nav class="lg:hidden fixed inset-x-0 bottom-0 z-30 border-t border-neutral-200/80 bg-white/95 backdrop-blur" style="padding-bottom: env(safe-area-inset-bottom);" aria-label="Atalhos">
                <div class="mx-auto grid max-w-md grid-cols-5">
                    @foreach ($bottomNav as [$bnRoute, $bnActive, $bnLabel, $bnIcon])
                        @php
                            $bnOn = request()->routeIs($bnActive);
                        @endphp
                        <a href="{{ route($bnRoute) }}" @class(['flex flex-col items-center gap-0.5 pb-2 pt-2.5 text-[10.5px] font-semibold transition', 'text-[#0d7a5f]' => $bnOn, 'text-neutral-500' => ! $bnOn])>
                            @if ($bnIcon)
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $bnOn ? '2' : '1.6' }}" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $bnIcon }}" /></svg>
                            @else
                                <img src="/img/leo/avatar-leo.webp?v=4" alt="" @class(['h-6 w-6 rounded-full', 'ring-2 ring-[#0d7a5f]' => $bnOn])>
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
            @endunless

            {{-- Mobile top bar: sidebar becomes an off-canvas drawer below the lg breakpoint --}}
            <div class="lg:hidden sticky top-0 z-30 flex items-center gap-3 pl-4 pr-14 py-3 border-b border-neutral-200/70 bg-white/95 backdrop-blur">
                <button type="button" @click="sidebarOpen = true" class="p-1.5 -ml-1.5 text-neutral-500 hover:text-neutral-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                    </svg>
                </button>
                <div class="flex items-center gap-2.5 min-w-0">
                    @if ($tenant?->logoUrl())
                        <img src="{{ $tenant->logoUrl() }}" class="h-8 w-8 rounded-lg object-cover ring-1 ring-neutral-200 shrink-0">
                    @else
                        <div class="h-8 w-8 rounded-lg flex items-center justify-center text-xs font-semibold shrink-0 text-white" style="background-color: #0d7a5f;">
                            {{ mb_substr($tenant?->name ?? '?', 0, 1) }}
                        </div>
                    @endif
                    <span class="text-sm font-semibold truncate text-neutral-900">{{ $tenant?->name }}</span>
                </div>
            </div>

            {{-- Backdrop, mobile only --}}
            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 class="lg:hidden fixed inset-0 z-40 bg-black/60"></div>

            <aside
                class="w-72 lg:w-64 shrink-0 flex flex-col
                       fixed inset-y-0 left-0 z-50 -translate-x-full transition-transform duration-200 ease-out
                       lg:static lg:translate-x-0"
                style="background-color: #ffffff; box-shadow: inset -1px 0 0 0 #ece9e2;"
                :class="sidebarOpen && '!translate-x-0'">
                <div class="p-5 lg:pr-12 flex items-center justify-between gap-2" style="box-shadow: inset 0 -1px 0 0 #ece9e2;">
                    <div class="flex items-center gap-3 min-w-0">
                        @if ($tenant?->logoUrl())
                            <img src="{{ $tenant->logoUrl() }}" class="h-10 w-10 rounded-xl object-cover ring-1 ring-neutral-200 shrink-0">
                        @else
                            <div class="h-10 w-10 rounded-xl flex items-center justify-center text-sm font-semibold shrink-0 text-white" style="background-color: #0d7a5f;">
                                {{ mb_substr($tenant?->name ?? '?', 0, 1) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="text-sm font-semibold truncate text-neutral-900">{{ $tenant?->name }}</div>
                            <div class="text-[11px] uppercase tracking-wide" style="color: {{ $tenant?->plan_tier === 'premium' ? '#a97b1f' : '#8c8a83' }};">{{ $tenant?->isLifetime() ? 'Vitalício' : $tenant?->planName() }}{{ $tenant?->plan_tier === 'premium' ? ' · Premium' : '' }}</div>
                        </div>
                    </div>
                    <button type="button" @click="sidebarOpen = false" class="lg:hidden shrink-0 p-1.5 text-neutral-400 hover:text-neutral-900 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 p-3 space-y-0.5 overflow-y-auto">
                    @foreach ($navItems as $item)
                        @if ($item['group'] !== '' && ($loop->first || $navItems[$loop->index - 1]['group'] !== $item['group']))
                            <div class="px-3 pt-5 pb-1.5 text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-neutral-400">{{ $item['group'] }}</div>
                        @endif
                        @php $active = request()->routeIs(...($item['active'] ?? [$item['route']])); @endphp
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
                                    @case('users')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.63M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                        </svg>
                                        @break
                                    @case('clipboard')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3.28a1 1 0 0 1 .948.684l.4 1.2a1 1 0 0 0 .948.684H13a1 1 0 0 0 .948-.684l.4-1.2A1 1 0 0 1 15.28 3H17a2 2 0 0 1 2 2v3" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 14v7m-3.5-3.5 3.5 3.5 3.5-3.5" />
                                        </svg>
                                        @break
                                    @case('receipt')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5 5.25 6l2.25 1.5L9.75 6 12 7.5 14.25 6l2.25 1.5L18.75 6 21 7.5v11.25L18.75 18l-2.25 1.5-2.25-1.5-2.25 1.5-2.25-1.5-2.25 1.5L5.25 18 3 18.75V7.5Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 10.5h7.5m-7.5 3h4.5" />
                                        </svg>
                                        @break
                                    @case('document-text')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                        </svg>
                                        @break
                                    @case('whatsapp')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" fill="currentColor" class="h-5 w-5">
                                            <path d="M16.001 3.2c-7.064 0-12.8 5.736-12.8 12.8 0 2.259.593 4.472 1.718 6.418L3.2 28.8l6.563-1.719a12.741 12.741 0 0 0 6.238 1.619h.005c7.064 0 12.8-5.736 12.8-12.8S23.07 3.2 16.001 3.2zm7.504 18.204c-.319.898-1.582 1.646-2.582 1.859-.688.145-1.586.26-4.611-.988-3.871-1.601-6.364-5.539-6.559-5.797-.187-.258-1.57-2.089-1.57-3.985s.984-2.828 1.334-3.215c.293-.321.775-.469 1.239-.469.15 0 .285.008.406.014.356.015.535.036.769.598.293.703.996 2.434 1.082 2.612.088.178.146.386.03.626-.111.242-.166.391-.328.601-.163.211-.343.469-.489.63-.163.181-.333.377-.143.699.19.322.845 1.394 1.815 2.257 1.246 1.112 2.288 1.462 2.629 1.622.336.157.535.132.732-.081.198-.213.856-.998 1.086-1.34.23-.343.459-.283.769-.169.312.114 1.973.93 2.312 1.099.34.169.567.253.649.396.083.145.083.834-.236 1.732z" />
                                        </svg>
                                        @break
                                    @case('coin')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5v9m-2.5-6.75c0-1.036 1.12-1.875 2.5-1.875s2.5.84 2.5 1.875c0 1.036-1.12 1.5-2.5 1.5s-2.5.464-2.5 1.5c0 1.036 1.12 1.875 2.5 1.875s2.5-.84 2.5-1.875" />
                                        </svg>
                                        @break
                                    @case('link')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                        </svg>
                                        @break
                                    @case('globe')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12h18M12 3c2.25 2.5 3.5 5.7 3.5 9s-1.25 6.5-3.5 9c-2.25-2.5-3.5-5.7-3.5-9s1.25-6.5 3.5-9Z" />
                                        </svg>
                                        @break
                                    @case('user-circle')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        @break
                                    @case('toggle')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <rect x="2.25" y="7.5" width="19.5" height="9" rx="4.5" />
                                            <circle cx="16.5" cy="12" r="2.75" fill="currentColor" stroke="none" />
                                        </svg>
                                        @break
                                    @case('calendar')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0V11.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5" />
                                        </svg>
                                        @break
                                    @case('scissors')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <circle cx="6" cy="7.5" r="2.25" />
                                            <circle cx="6" cy="16.5" r="2.25" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.7 9.1 19.5 19.5M19.5 4.5 7.7 14.9" />
                                        </svg>
                                        @break
                                    @case('badge')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <rect x="4.5" y="3.75" width="15" height="16.5" rx="2.5" />
                                            <circle cx="12" cy="10.5" r="2.5" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 16.5c.6-1.8 2.05-2.75 3.75-2.75s3.15.95 3.75 2.75" />
                                        </svg>
                                        @break
                                    @case('shop')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75V21h16.5V9.75M3.75 9.75 5.25 3h13.5l1.5 6.75m-16.5 0h16.5m-16.5 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0" />
                                        </svg>
                                        @break
                                    @case('cart')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.836l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.994-4.693 2.602-7.153.083-.335-.17-.66-.516-.66H5.106M7.5 14.25 5.106 5.106M9.75 18.75a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm9 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                                        </svg>
                                        @break
                                    @case('truck')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-12H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h1.5m8.625-13.5H16.5v6.75m-9-1.5h6.75" />
                                        </svg>
                                        @break
                                    @case('leo')
                                        <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-6 w-6 -m-0.5 rounded-full">
                                        @break
                                    @case('sparkles')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                                        </svg>
                                        @break
                                    @case('star')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                                        </svg>
                                        @break
                                    @case('cog')
                                        @include('livewire.admin.settings._icon', ['name' => 'cog'])
                                        @break
                                    @case('gift')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v13.5m0-13.5H6.75A2.25 2.25 0 0 1 4.5 6 2.25 2.25 0 0 1 6.75 3.75c2.25 0 4.5 2.25 5.25 4.5Zm0 0h5.25A2.25 2.25 0 0 0 19.5 6a2.25 2.25 0 0 0-2.25-2.25c-2.25 0-4.5 2.25-5.25 4.5Zm-8.25 3h16.5v7.5A2.25 2.25 0 0 1 17.75 21H6.25A2.25 2.25 0 0 1 4 18.75v-7.5Z" />
                                        </svg>
                                        @break
                                    @case('camera')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574v9.176c0 1.24 1.01 2.25 2.25 2.25h15c1.24 0 2.25-1.01 2.25-2.25V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.19 2.19 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.19 2.19 0 0 0-1.736 1.039l-.821 1.316Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                                        </svg>
                                @endswitch
                            </span>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="p-3" style="box-shadow: inset 0 1px 0 0 #ece9e2;">
                    <div class="px-3 pb-2 text-xs text-neutral-400 truncate">
                        Logado como {{ \Illuminate\Support\Facades\Auth::guard('admin')->user()?->name }}
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-neutral-500 hover:bg-neutral-50 hover:text-red-600 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                            Sair
                        </button>
                    </form>
                </div>
            </aside>
        @endauth
        <main @class(["admin-main flex-1 p-4 sm:p-6 lg:p-8 max-w-6xl min-w-0", "pb-28 sm:pb-28" => ! request()->routeIs("admin.leo")])>
            @auth('admin')
                @if ($tenant?->isOnTrial() && ! request()->routeIs('admin.profile.edit'))
                    @php
                        $daysLeft = $tenant->trialDaysRemaining();
                    @endphp
                    <a href="{{ route('admin.profile.edit') }}"
                       @class([
                           'mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl px-4 py-3.5 transition shadow-sm',
                           'bg-red-50/80 ring-1 ring-red-200/70 hover:bg-red-50' => $daysLeft <= 2,
                           'bg-amber-50/80 ring-1 ring-amber-200/70 hover:bg-amber-50' => $daysLeft > 2,
                       ])>
                        <div class="flex items-center gap-3">
                            <span @class([
                                'h-2 w-2 rounded-full shrink-0',
                                'bg-red-400' => $daysLeft <= 2,
                                'bg-amber-400' => $daysLeft > 2,
                            ])></span>
                            <p class="text-sm text-slate-700">
                                @if ($daysLeft <= 0)
                                    Seu teste grátis termina <b>hoje</b>.
                                @else
                                    Faltam <b>{{ $daysLeft }} {{ Str::plural('dia', $daysLeft) }}</b> do seu teste grátis.
                                @endif
                                Continue com a gente!
                            </p>
                        </div>
                        <span @class([
                            'text-xs font-semibold rounded-lg px-3 py-1.5 shrink-0',
                            'bg-red-400 text-red-950' => $daysLeft <= 2,
                            'bg-amber-400 text-amber-950' => $daysLeft > 2,
                        ])>
                            Assinar agora
                        </span>
                    </a>
                @endif
            @endauth
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>
