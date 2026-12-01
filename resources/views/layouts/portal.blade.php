<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @php
        $ogTenant = \App\Support\TenantContext::current();
        $ogTitle = $title ?? $ogTenant?->name;
        $ogDescription = 'Atendimento, cobranças e muito mais -- tudo em um só lugar.';
        $ogImage = $ogTenant?->logoUrl();
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <title>{{ $ogTitle }}</title>
    <meta name="description" content="{{ $ogDescription }}">

    {{-- A logo do lojista como favicon -- sem isso, o navegador cai pro
         favicon.ico genérico do projeto (mesmo em todos os tenants), sem
         nenhuma cara própria na aba. --}}
    @if ($ogImage)
        <link rel="icon" href="{{ $ogImage }}">
        <link rel="apple-touch-icon" href="{{ $ogImage }}">
    @endif

    {{-- Open Graph / Twitter Card -- so sharing this tenant's link on
         WhatsApp/Instagram shows a real preview card instead of a bare URL. --}}
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDescription }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{-- Fonte arredondada e encorpada (Nunito) pros títulos -- a mesma do Hub repaginado. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
    <style> main h1 { font-family: 'Nunito', ui-rounded, system-ui, sans-serif; font-weight: 800; letter-spacing: -0.01em; } </style>
</head>
@php
    $hubTheme = \App\Support\HubTheme::current();
    $loggedIn = \Illuminate\Support\Facades\Auth::guard('portal')->check();
    $portalTenant = \App\Support\TenantContext::current();
    // Serviços and Contrato deliberately don't get their own nav slot --
    // they're lower-frequency than the others (checked occasionally, not
    // daily) and live inside Conta instead, keeping the bar from growing
    // a slot per module as tenants activate more of them.
    $navItems = [
        ['route' => 'portal.dashboard', 'label' => 'Início', 'icon' => 'home'],
        ...($portalTenant?->hasModule('invoicing') ? [
            ['route' => 'portal.invoices.index', 'label' => 'Cobranças', 'icon' => 'receipt'],
        ] : []),
        ...($portalTenant?->hasModule('scheduling') ? [
            ['route' => 'portal.scheduling.index', 'label' => 'Agenda', 'icon' => 'calendar'],
        ] : []),
        ...($portalTenant?->hasModule('catalog') ? [
            ['route' => 'portal.catalog.index', 'label' => 'Loja', 'icon' => 'shop'],
        ] : []),
        ['route' => 'portal.profile.edit', 'label' => 'Conta', 'icon' => 'user-circle'],
    ];
@endphp
<body class="min-h-screen flex flex-col antialiased" style="background-color: {{ $hubTheme['background'] }}; color: {{ $hubTheme['foreground'] }};">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
        <div class="ardesk-blob absolute -top-24 -left-20 h-72 w-72 rounded-full blur-3xl opacity-25" style="background: {{ $hubTheme['button'] }};"></div>
        <div class="ardesk-blob absolute top-1/3 -right-24 h-80 w-80 rounded-full blur-3xl opacity-[0.15]" style="background: {{ $hubTheme['button'] }}; animation-delay: -6s;"></div>
        <div class="ardesk-blob absolute bottom-0 left-1/4 h-64 w-64 rounded-full blur-3xl opacity-10" style="background: {{ $hubTheme['foreground'] }}; animation-delay: -11s;"></div>
    </div>

    @unless ($immersive ?? false)
    <header class="px-6 pt-6">
        <a href="{{ route('portal.hub') }}" class="ardesk-fade-up mx-auto w-fit flex items-center justify-center gap-2">
            @if ($portalTenant?->logoUrl())
                <img src="{{ $portalTenant->logoUrl() }}" alt="" class="h-5 w-5 rounded-full object-cover ring-1"
                     style="--tw-ring-color: color-mix(in srgb, {{ $hubTheme['foreground'] }} 15%, transparent);">
            @else
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400/80"></span>
            @endif
            <span class="text-xs font-medium tracking-wide opacity-60">{{ $portalTenant?->name }}</span>
        </a>
    </header>
    @endunless

    <main class="flex-1 {{ ($immersive ?? false) ? 'sm:px-6 sm:pt-6 pb-10' : 'px-6 py-10' }} {{ $loggedIn ? 'pb-24' : '' }}">
        {{-- Every other portal screen (hub, login, dashboard...) is a
             single narrow card by design, so it stays capped at max-w-md
             even on a wide screen. A product grid is different -- capping
             it the same way just wastes the whole screen on desktop/tablet,
             so pages that need more room opt in via the Layout attribute's
             $wide param (e.g. Catalog\Index). --}}
        <div class="mx-auto {{ ($wide ?? false) ? 'max-w-6xl xl:max-w-7xl 2xl:max-w-[1440px]' : 'max-w-md' }}">
            {{ $slot }}
        </div>
    </main>

    @if ($loggedIn)
        <nav class="fixed bottom-0 inset-x-0 px-4 pb-4 pt-2">
            {{-- overflow-x-auto + shrink-0 per item: with enough modules
                 active (or on a narrow phone), the items no longer fit
                 max-w-md at once -- this scrolls instead of spilling icons
                 outside the rounded pill, which is what happened before. --}}
            <div class="mx-auto max-w-md rounded-2xl backdrop-blur flex items-center justify-around py-2 overflow-x-auto"
                 style="background-color: color-mix(in srgb, {{ $hubTheme['background'] }} 80%, {{ $hubTheme['isDark'] ? 'white' : 'black' }} 8%); box-shadow: 0 0 0 1px color-mix(in srgb, {{ $hubTheme['foreground'] }} 10%, transparent), 0 8px 24px rgba(0,0,0,0.25); scrollbar-width: none;">
                @foreach ($navItems as $item)
                    @php
                        $active = request()->routeIs($item['route'])
                            || ($item['route'] === 'portal.invoices.index' && request()->routeIs('portal.invoices.show'))
                            || ($item['route'] === 'portal.catalog.index' && request()->routeIs('portal.orders.*'));
                    @endphp
                    <a href="{{ route($item['route']) }}" class="flex flex-col items-center gap-1 px-3.5 py-1.5 rounded-xl transition shrink-0 {{ $active ? '' : 'opacity-50 hover:opacity-80' }}"
                       style="{{ $active ? 'background-color: color-mix(in srgb, '.$hubTheme['button'].' 15%, transparent); color: '.$hubTheme['button'].';' : '' }}">
                        @switch($item['icon'])
                            @case('home')
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12 11.204 3.045a1.125 1.125 0 0 1 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />
                                </svg>
                                @break
                            @case('receipt')
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5 5.25 6l2.25 1.5L9.75 6 12 7.5 14.25 6l2.25 1.5L18.75 6 21 7.5v11.25L18.75 18l-2.25 1.5-2.25-1.5-2.25 1.5-2.25-1.5-2.25 1.5L5.25 18 3 18.75V7.5Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 10.5h7.5m-7.5 3h4.5" />
                                </svg>
                                @break
                            @case('wrench')
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75a4.5 4.5 0 0 1-4.884 4.484c-1.076-.091-2.264.071-2.95.904l-7.152 8.684a2.548 2.548 0 1 1-3.586-3.586l8.684-7.152c.833-.686.995-1.874.904-2.95a4.5 4.5 0 0 1 6.336-4.486l-3.276 3.276a3.004 3.004 0 0 0 2.25 2.25l3.276-3.276c.256.565.398 1.192.398 1.852Z" />
                                </svg>
                                @break
                            @case('document')
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                                @break
                            @case('user-circle')
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                @break
                            @case('calendar')
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0V11.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5" />
                                </svg>
                                @break
                            @case('shop')
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75V21h16.5V9.75M3.75 9.75 5.25 3h13.5l1.5 6.75m-16.5 0h16.5m-16.5 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0" />
                                </svg>
                        @endswitch
                        <span class="text-[10px] font-medium">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </nav>
    @endif

    <footer class="px-6 py-6 text-center text-[11px] tracking-wide opacity-40 {{ $loggedIn ? 'hidden' : '' }} {{ ($immersive ?? false) ? 'lg:hidden' : '' }}">
        <a href="https://{{ config('ardesk.dev_subdomain') }}.{{ config('ardesk.base_domain') }}/login">
            &copy; {{ now()->year }} {{ \App\Support\TenantContext::current()?->name }}
        </a>
    </footer>

    @livewireScripts
</body>
</html>
