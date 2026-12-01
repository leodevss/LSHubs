<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <link rel="icon" type="image/png" sizes="32x32" href="/img/brand/favicon-32.png?v=2">
    <link rel="apple-touch-icon" href="/img/brand/apple-touch-icon.png?v=3">
    <title>{{ $title ?? 'LSHubs' }} — Minha Agenda</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="text-slate-900 antialiased" style="background: linear-gradient(180deg, #f7fbf8 0%, #eef6f1 55%, #e8f2ec 100%); min-height: 100vh;">
    @auth('professional')
        @php($professional = \Illuminate\Support\Facades\Auth::guard('professional')->user()?->professional)
        <div class="sticky top-0 z-30 flex items-center justify-between gap-3 px-4 sm:px-6 py-3 border-b border-slate-200 bg-white/90 backdrop-blur">
            <div class="flex items-center gap-2.5 min-w-0">
                @if ($professional?->photoUrl())
                    <img src="{{ $professional->photoUrl() }}" class="h-8 w-8 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                @else
                    <div class="h-8 w-8 rounded-full flex items-center justify-center text-xs font-semibold shrink-0 text-white" style="background-color: #1f9e6b;">
                        {{ mb_substr($professional?->name ?? '?', 0, 1) }}
                    </div>
                @endif
                <span class="text-sm font-semibold truncate">{{ $professional?->name }}</span>
            </div>
            <form method="POST" action="{{ route('professional.logout') }}">
                @csrf
                <button type="submit" class="text-sm text-slate-500 hover:text-red-600 transition">Sair</button>
            </form>
        </div>
    @endauth

    <main class="max-w-lg mx-auto p-4 sm:p-6">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
