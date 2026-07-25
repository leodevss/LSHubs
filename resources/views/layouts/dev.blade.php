<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'LSHubs' }} — Painel LewSoft</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="text-slate-100 antialiased" style="background:radial-gradient(120% 100% at 50% 0%, #1e293b 0%, #0f172a 55%, #020617 100%);">
    <div class="min-h-screen flex">
        @auth('dev')
            @php
                $navItems = [
                    ['route' => 'dev.dashboard', 'label' => 'Dashboard', 'icon' => 'chart'],
                    ['route' => 'dev.tenants.index', 'label' => 'Lojistas', 'icon' => 'building'],
                ];
            @endphp
            <aside class="w-64 shrink-0 border-r border-white/5 bg-black/20 backdrop-blur flex flex-col">
                <div class="p-5 border-b border-white/5">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-xl bg-gradient-to-br from-emerald-600 to-slate-900 ring-1 ring-white/10 flex items-center justify-center text-sm font-bold">
                            L
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold truncate">LewSoft</div>
                            <div class="text-[11px] text-slate-500 uppercase tracking-wide">Painel LSHubs</div>
                        </div>
                    </div>
                </div>

                <nav class="flex-1 p-3 space-y-1">
                    @foreach ($navItems as $item)
                        @php $active = request()->routeIs($item['route']) || ($item['route'] === 'dev.tenants.index' && request()->routeIs('dev.tenants.*')); @endphp
                        <a href="{{ route($item['route']) }}"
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
                                    @case('building')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h9a1.5 1.5 0 0 1 1.5 1.5V21H4.5V4.5A1.5 1.5 0 0 1 6 3Zm3 4.5h.008v.008H9V7.5Zm0 3.75h.008v.008H9v-.008Zm0 3.75h.008v.008H9V15Zm3.75-7.5h.008v.008h-.008V7.5Zm0 3.75h.008v.008h-.008v-.008Zm0 3.75h.008v.008h-.008V15ZM19.5 21V9.75a1.5 1.5 0 0 0-1.5-1.5h-3v.75" />
                                        </svg>
                                @endswitch
                            </span>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="p-3 border-t border-white/5">
                    <div class="px-3 pb-2 text-xs text-slate-500 truncate">
                        Logado como {{ \Illuminate\Support\Facades\Auth::guard('dev')->user()?->name }}
                    </div>
                    <form method="POST" action="{{ route('dev.logout') }}">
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
        <main class="flex-1 p-8 max-w-6xl">
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>
