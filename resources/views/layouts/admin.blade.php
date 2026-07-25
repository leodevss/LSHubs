<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'LSHubs' }} — {{ \App\Support\TenantContext::current()?->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="text-slate-100 antialiased" style="background:radial-gradient(120% 100% at 50% 0%, #1e293b 0%, #0f172a 55%, #020617 100%);">
    <div class="min-h-screen lg:flex" x-data="{ sidebarOpen: false }">
        @auth('admin')
            @php
                $tenant = \App\Support\TenantContext::current();
                $navItems = [
                    ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'chart'],
                    ['route' => 'admin.customers.index', 'label' => 'Clientes', 'icon' => 'users'],
                    ...($tenant?->hasModule('scheduling') ? [
                        ['route' => 'admin.appointments.index', 'label' => 'Agendamentos', 'icon' => 'calendar'],
                        ['route' => 'admin.services.index', 'label' => 'Serviços', 'icon' => 'scissors'],
                        ['route' => 'admin.professionals.index', 'label' => 'Profissionais', 'icon' => 'badge'],
                    ] : []),
                    ...($tenant?->hasModule('catalog') ? [
                        ['route' => 'admin.products.index', 'label' => 'Produtos', 'icon' => 'shop'],
                        ['route' => 'admin.orders.index', 'label' => 'Pedidos', 'icon' => 'cart'],
                        ['route' => 'admin.delivery-settings.edit', 'label' => 'Entrega', 'icon' => 'truck'],
                    ] : []),
                    ...($tenant?->hasModule('service_orders') ? [
                        ['route' => 'admin.service-orders.index', 'label' => 'Ordens de Serviço', 'icon' => 'clipboard'],
                        ['route' => 'admin.quotes.index', 'label' => 'Orçamentos', 'icon' => 'document-text'],
                    ] : []),
                    ...($tenant?->hasModule('invoicing') ? [
                        ['route' => 'admin.invoices.index', 'label' => 'Cobranças', 'icon' => 'receipt'],
                        ['route' => 'admin.asaas.edit', 'label' => 'Asaas', 'icon' => 'coin'],
                    ] : []),
                    ['route' => 'admin.whatsapp.edit', 'label' => 'WhatsApp', 'icon' => 'whatsapp'],
                    ['route' => 'admin.hub-settings.edit', 'label' => 'Hub Digital', 'icon' => 'link'],
                    ['route' => 'admin.modules.edit', 'label' => 'Módulos', 'icon' => 'toggle'],
                    ['route' => 'admin.profile.edit', 'label' => 'Minha Conta', 'icon' => 'user-circle'],
                ];
            @endphp
            {{-- Mobile top bar: sidebar becomes an off-canvas drawer below the lg breakpoint --}}
            <div class="lg:hidden sticky top-0 z-30 flex items-center gap-3 px-4 py-3 border-b border-white/5 bg-black/40 backdrop-blur">
                <button type="button" @click="sidebarOpen = true" class="p-1.5 -ml-1.5 text-slate-300 hover:text-white transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                    </svg>
                </button>
                <div class="flex items-center gap-2.5 min-w-0">
                    @if ($tenant?->logoUrl())
                        <img src="{{ $tenant->logoUrl() }}" class="h-8 w-8 rounded-lg object-cover ring-1 ring-white/10 shrink-0">
                    @else
                        <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 flex items-center justify-center text-xs font-semibold shrink-0">
                            {{ mb_substr($tenant?->name ?? '?', 0, 1) }}
                        </div>
                    @endif
                    <span class="text-sm font-semibold truncate">{{ $tenant?->name }}</span>
                </div>
            </div>

            {{-- Backdrop, mobile only --}}
            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 class="lg:hidden fixed inset-0 z-40 bg-black/60"></div>

            <aside
                class="w-72 lg:w-64 shrink-0 border-r border-white/5 bg-[#0b0f1a] lg:bg-black/20 backdrop-blur flex flex-col
                       fixed inset-y-0 left-0 z-50 -translate-x-full transition-transform duration-200 ease-out
                       lg:static lg:translate-x-0"
                :class="sidebarOpen && '!translate-x-0'">
                <div class="p-5 border-b border-white/5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        @if ($tenant?->logoUrl())
                            <img src="{{ $tenant->logoUrl() }}" class="h-10 w-10 rounded-xl object-cover ring-1 ring-white/10 shrink-0">
                        @else
                            <div class="h-10 w-10 rounded-xl bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 flex items-center justify-center text-sm font-semibold shrink-0">
                                {{ mb_substr($tenant?->name ?? '?', 0, 1) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="text-sm font-semibold truncate">{{ $tenant?->name }}</div>
                            <div class="text-[11px] text-slate-500 uppercase tracking-wide">{{ $tenant?->plan_tier === 'premium' ? 'Plano Premium' : 'Plano Standard' }}</div>
                        </div>
                    </div>
                    <button type="button" @click="sidebarOpen = false" class="lg:hidden shrink-0 p-1.5 text-slate-500 hover:text-white transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
                    @foreach ($navItems as $item)
                        @php $active = request()->routeIs($item['route']); @endphp
                        <a href="{{ route($item['route']) }}" @click="sidebarOpen = false"
                           @class([
                               'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                               'bg-white/[0.06] text-white' => $active,
                               'text-slate-400 hover:bg-white/[0.03] hover:text-slate-200' => ! $active,
                           ])>
                            <span class="shrink-0">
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
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5">
                                            <path d="M3.75 3.5a.75.75 0 0 1 1.014-.7l16.5 6.5a.75.75 0 0 1 0 1.4l-16.5 6.5a.75.75 0 0 1-1.014-.7v-4.882l9.582-1.618-9.582-1.618V3.5Z" />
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
                                @endswitch
                            </span>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="p-3 border-t border-white/5">
                    <div class="px-3 pb-2 text-xs text-slate-500 truncate">
                        Logado como {{ \Illuminate\Support\Facades\Auth::guard('admin')->user()?->name }}
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400 hover:bg-white/[0.03] hover:text-red-400 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                            Sair
                        </button>
                    </form>
                </div>
            </aside>
        @endauth
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-6xl min-w-0">
            @auth('admin')
                @if ($tenant?->isOnTrial() && ! request()->routeIs('admin.profile.edit'))
                    @php($daysLeft = $tenant->trialDaysRemaining())
                    <a href="{{ route('admin.profile.edit') }}"
                       @class([
                           'mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl px-4 py-3 ring-1 backdrop-blur transition',
                           'bg-red-500/10 ring-red-500/20 hover:bg-red-500/15' => $daysLeft <= 2,
                           'bg-amber-500/10 ring-amber-500/20 hover:bg-amber-500/15' => $daysLeft > 2,
                       ])>
                        <div class="flex items-center gap-3">
                            <span @class([
                                'h-2 w-2 rounded-full shrink-0',
                                'bg-red-400' => $daysLeft <= 2,
                                'bg-amber-400' => $daysLeft > 2,
                            ])></span>
                            <p class="text-sm text-slate-200">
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
