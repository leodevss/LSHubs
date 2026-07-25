<div>
    <div class="mb-8">
        <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>
        <p class="text-sm text-slate-500 mt-1">Visão geral da plataforma LSHubs.</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 p-5 backdrop-blur">
            <div class="flex items-center justify-between">
                <span class="text-sm text-slate-400">Lojistas</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-sky-500/10 text-sky-400 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h9a1.5 1.5 0 0 1 1.5 1.5V21H4.5V4.5A1.5 1.5 0 0 1 6 3Zm3 4.5h.008v.008H9V7.5Zm0 3.75h.008v.008H9v-.008Zm0 3.75h.008v.008H9V15Zm3.75-7.5h.008v.008h-.008V7.5Zm0 3.75h.008v.008h-.008v-.008Zm0 3.75h.008v.008h-.008V15ZM19.5 21V9.75a1.5 1.5 0 0 0-1.5-1.5h-3v.75" />
                    </svg>
                </span>
            </div>
            <div class="text-3xl font-semibold mt-4">{{ $totalTenants }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $activeTenants }} ativo(s) &middot; {{ $suspendedTenants }} suspenso(s)</div>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 p-5 backdrop-blur">
            <div class="flex items-center justify-between">
                <span class="text-sm text-slate-400">Assinantes pagos</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-400 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <div class="text-3xl font-semibold mt-4 text-emerald-400">{{ $payingTenants }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $trialTenants }} em trial</div>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 p-5 backdrop-blur">
            <div class="flex items-center justify-between">
                <span class="text-sm text-slate-400">MRR</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-amber-500/10 text-amber-400 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5v9m-2.5-6.75c0-1.036 1.12-1.875 2.5-1.875s2.5.84 2.5 1.875c0 1.036-1.12 1.5-2.5 1.5s-2.5.464-2.5 1.5c0 1.036 1.12 1.875 2.5 1.875s2.5-.84 2.5-1.875" />
                    </svg>
                </span>
            </div>
            <div class="text-3xl font-semibold mt-4">R$ {{ number_format($mrr, 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-1">receita mensal recorrente</div>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 p-5 backdrop-blur">
            <div class="flex items-center justify-between">
                <span class="text-sm text-slate-400">Clientes finais</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-violet-500/10 text-violet-400 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.63M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </span>
            </div>
            <div class="text-3xl font-semibold mt-4">{{ $totalCustomers }}</div>
            <div class="text-xs text-slate-500 mt-1">em toda a plataforma</div>
        </div>
    </div>

    <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
        <div class="px-5 py-4 border-b border-white/5 flex items-center justify-between">
            <h2 class="text-sm font-semibold">Cadastros recentes</h2>
            <a href="{{ route('dev.tenants.index') }}" class="text-xs text-slate-500 hover:text-slate-300 transition">Ver todos &rarr;</a>
        </div>
        @forelse ($recentTenants as $tenant)
            <a href="{{ route('dev.tenants.edit', $tenant) }}"
               class="flex items-center gap-4 px-5 py-3.5 hover:bg-white/[0.03] transition {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                <div class="h-9 w-9 shrink-0 rounded-full bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 flex items-center justify-center text-xs font-semibold">
                    {{ mb_substr($tenant->name, 0, 1) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium truncate">{{ $tenant->name }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ $tenant->subdomain }}.{{ config('ardesk.base_domain') }} &middot; {{ $tenant->business_type ?: 'tipo não informado' }}</div>
                </div>
                <span class="text-xs text-slate-500 shrink-0">{{ $tenant->created_at->format('d/m/Y') }}</span>
            </a>
        @empty
            <div class="px-5 py-10 text-center text-sm text-slate-500">Nenhum lojista cadastrado ainda.</div>
        @endforelse
    </div>
</div>
