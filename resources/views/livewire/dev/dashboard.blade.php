@php
    $hour = (int) now()->setTimezone('America/Sao_Paulo')->format('G');
    $greeting = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');
    $first = explode(' ', (string) auth('dev')->user()?->name)[0];
    $kpis = [
        ['Lojistas', $totalTenants, $activeTenants.' ativo(s) · '.$suspendedTenants.' suspenso(s)', 'bg-sky-50 text-sky-600', 'M3.75 21h16.5M4.5 3h9a1.5 1.5 0 0 1 1.5 1.5V21H4.5V4.5A1.5 1.5 0 0 1 6 3Zm3 4.5h.008v.008H9V7.5Zm0 3.75h.008v.008H9v-.008Zm0 3.75h.008v.008H9V15Zm3.75-7.5h.008v.008h-.008V7.5Zm0 3.75h.008v.008h-.008v-.008Zm0 3.75h.008v.008h-.008V15ZM19.5 21V9.75a1.5 1.5 0 0 0-1.5-1.5h-3v.75'],
        ['Assinantes pagos', $payingTenants, $trialTenants.' em teste grátis', 'bg-emerald-50 text-emerald-600', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        ['MRR', 'R$ '.number_format($mrr, 0, ',', '.'), 'receita mensal recorrente', 'bg-amber-50 text-amber-600', 'M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        ['Clientes finais', $totalCustomers, 'em toda a plataforma', 'bg-violet-50 text-violet-600', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.63M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
    ];
    $palette = ['#10b981', '#0ea5e9', '#6366f1', '#ec4899', '#f59e0b', '#14b8a6'];
@endphp
<div>
    {{-- Boas-vindas --}}
    <div class="mb-6 overflow-hidden rounded-3xl p-6 text-white sm:p-7" style="background: linear-gradient(125deg, #0a4d3f 0%, #0d7a5f 45%, #10b981 100%);">
        <div class="flex flex-wrap items-end justify-between gap-5">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-white/75">{{ ucfirst(now()->setTimezone('America/Sao_Paulo')->locale('pt_BR')->isoFormat('dddd, D [de] MMMM')) }}</p>
                <h1 class="mt-1 text-[28px] font-extrabold leading-tight tracking-tight">{{ $greeting }}{{ $first ? ', '.$first : '' }}!</h1>
                <p class="mt-1 text-sm text-white/80">
                    {{ $newThisMonth }} {{ $newThisMonth === 1 ? 'cadastro novo' : 'cadastros novos' }} este mês
                    @if ($endingTrials->isNotEmpty()) · {{ $endingTrials->count() }} {{ $endingTrials->count() === 1 ? 'teste acabando' : 'testes acabando' }} na semana @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('dev.prospeccao.fila') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm transition hover:bg-emerald-50">
                    Fila do dia
                    @if ($fila)
                        <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-extrabold text-amber-950">{{ $fila }}</span>
                    @endif
                </a>
                <a href="{{ route('dev.tenants.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-bold text-white ring-1 ring-white/25 transition hover:bg-white/20">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    Novo lojista
                </a>
            </div>
        </div>
    </div>

    @if ($problemas)
        <a href="{{ route('dev.problemas.index') }}" class="mb-6 flex items-center gap-3 rounded-2xl bg-red-50 px-4 py-3.5 ring-1 ring-red-200 transition hover:bg-red-100/70">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-red-500 text-sm font-extrabold text-white">{{ $problemas }}</span>
            <span class="min-w-0 flex-1 text-sm font-semibold text-red-800">{{ $problemas === 1 ? 'Um lojista relatou um problema' : $problemas.' problemas relatados esperando você' }}</span>
            <span class="text-xs font-bold text-red-700">Ver</span>
        </a>
    @endif

    {{-- Indicadores --}}
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($kpis as [$kLabel, $kValue, $kSub, $kTone, $kIcon])
            <div class="rounded-2xl bg-white p-4 ring-1 ring-neutral-200 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12.5px] font-semibold text-neutral-500">{{ $kLabel }}</span>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $kTone }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-[18px] w-[18px]"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $kIcon }}" /></svg>
                    </span>
                </div>
                <div class="mt-3 text-[26px] font-extrabold tracking-tight tabular-nums">{{ $kValue }}</div>
                <div class="mt-0.5 truncate text-xs text-neutral-400">{{ $kSub }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        {{-- Cadastros recentes --}}
        <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
            <div class="flex items-center justify-between border-b border-neutral-100 px-5 py-4">
                <h2 class="text-[15px] font-bold">Cadastros recentes</h2>
                <a href="{{ route('dev.tenants.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Ver todos</a>
            </div>
            @forelse ($recentTenants as $tenant)
                @php
                    $color = $palette[$tenant->id % count($palette)];
                @endphp
                <a href="{{ route('dev.tenants.edit', $tenant) }}" class="flex items-center gap-3.5 px-5 py-3.5 transition hover:bg-neutral-50 {{ ! $loop->last ? 'border-b border-neutral-100' : '' }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-extrabold" style="background-color: color-mix(in srgb, {{ $color }} 14%, white); color: {{ $color }};">{{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold">{{ $tenant->name }}</span>
                        <span class="block truncate text-xs text-neutral-400">{{ $tenant->subdomain }}.{{ config('ardesk.base_domain') }} · {{ $tenant->business_type ?: 'tipo não informado' }}</span>
                    </span>
                    <span class="shrink-0 text-right">
                        @if ($tenant->isLifetime())
                            <span class="rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700">Vitalício</span>
                        @elseif ($tenant->subscription_active_until && $tenant->subscription_active_until->isFuture())
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Pagante</span>
                        @elseif ($tenant->isOnTrial())
                            <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700">Teste</span>
                        @else
                            <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold text-neutral-500">Vencido</span>
                        @endif
                        <span class="mt-1 block text-[11px] text-neutral-400">{{ $tenant->created_at->format('d/m/Y') }}</span>
                    </span>
                </a>
            @empty
                <div class="px-5 py-10 text-center text-sm text-neutral-500">Nenhum lojista cadastrado ainda.</div>
            @endforelse
        </section>

        <div class="space-y-4">
            {{-- Testes acabando --}}
            <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                <div class="border-b border-neutral-100 px-5 py-4">
                    <h2 class="text-[15px] font-bold">Testes acabando</h2>
                    <p class="text-xs text-neutral-400">Próximos 7 dias: bom momento pra um contato.</p>
                </div>
                @forelse ($endingTrials as $tenant)
                    @php
                        $days = (int) now()->diffInDays($tenant->trial_ends_at);
                    @endphp
                    <a href="{{ route('dev.tenants.edit', $tenant) }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-neutral-50 {{ ! $loop->last ? 'border-b border-neutral-100' : '' }}">
                        <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $tenant->name }}</span>
                        <span @class(['shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold', 'bg-red-50 text-red-600' => $days <= 1, 'bg-amber-50 text-amber-700' => $days > 1])>
                            {{ $days <= 0 ? 'hoje' : ($days === 1 ? 'amanhã' : 'em '.$days.' dias') }}
                        </span>
                    </a>
                @empty
                    <p class="px-5 py-6 text-center text-sm text-neutral-400">Nenhum teste acabando esta semana.</p>
                @endforelse
            </section>

            {{-- Celular x computador nos Hubs --}}
            <section class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-bold">Visitas nos Hubs</h2>
                    <span class="text-xs text-neutral-400">últimos 30 dias</span>
                </div>
                @if ($hubDevices)
                    <p class="mt-3 text-[26px] font-extrabold tabular-nums">{{ number_format($hubDevices['total'], 0, ',', '.') }}</p>
                    <div class="mt-3 flex h-2.5 overflow-hidden rounded-full bg-neutral-100">
                        <span class="h-full bg-emerald-500" style="width: {{ $hubDevices['mobile_pct'] }}%"></span>
                        <span class="h-full bg-sky-400" style="width: {{ 100 - $hubDevices['mobile_pct'] }}%"></span>
                    </div>
                    <div class="mt-2 flex justify-between text-xs font-semibold">
                        <span class="text-emerald-700">📱 Celular {{ $hubDevices['mobile_pct'] }}% ({{ $hubDevices['mobile'] }})</span>
                        <span class="text-sky-700">💻 Computador {{ 100 - $hubDevices['mobile_pct'] }}% ({{ $hubDevices['desktop'] }})</span>
                    </div>
                @else
                    <p class="mt-3 text-sm text-neutral-400">Começou a contar agora. Os números aparecem conforme os Hubs forem visitados.</p>
                @endif
            </section>

            {{-- Prospecção --}}
            <section class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-bold">Prospecção</h2>
                    <a href="{{ route('dev.prospeccao.dashboard') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Abrir</a>
                </div>
                <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <a href="{{ route('dev.prospeccao.fila') }}" class="rounded-xl bg-amber-50 px-2 py-3 ring-1 ring-amber-100 transition hover:ring-amber-300">
                        <span class="block text-xl font-extrabold text-amber-700">{{ $fila }}</span>
                        <span class="block text-[11px] font-semibold text-amber-800/70">na fila hoje</span>
                    </a>
                    <a href="{{ route('dev.prospeccao.pipeline') }}" class="rounded-xl bg-red-50 px-2 py-3 ring-1 ring-red-100 transition hover:ring-red-300">
                        <span class="block text-xl font-extrabold text-red-600">{{ $prospectsHot }}</span>
                        <span class="block text-[11px] font-semibold text-red-700/70">quentes</span>
                    </a>
                    <a href="{{ route('dev.prospeccao.prospects.index') }}" class="rounded-xl bg-neutral-50 px-2 py-3 ring-1 ring-neutral-200 transition hover:ring-neutral-300">
                        <span class="block text-xl font-extrabold text-neutral-800">{{ $prospectsTotal }}</span>
                        <span class="block text-[11px] font-semibold text-neutral-500">no total</span>
                    </a>
                </div>
            </section>
        </div>
    </div>
</div>
