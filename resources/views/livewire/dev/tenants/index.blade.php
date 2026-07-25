<div>
    <div class="mb-6 flex items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Lojistas</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $tenants->count() }} loja(s) na plataforma.</p>
        </div>
        <a href="{{ route('dev.tenants.create') }}" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-4 py-2.5 text-sm hover:bg-white transition shrink-0">
            + Novo lojista
        </a>
    </div>

    <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-white/10 text-left text-xs text-slate-500 uppercase tracking-wide">
                        <th class="px-5 py-3 font-medium">Loja</th>
                        <th class="px-5 py-3 font-medium">Admin</th>
                        <th class="px-5 py-3 font-medium">Negócio</th>
                        <th class="px-5 py-3 font-medium">Plano</th>
                        <th class="px-5 py-3 font-medium">Acesso</th>
                        <th class="px-5 py-3 font-medium text-right">Clientes</th>
                        <th class="px-5 py-3 font-medium">Desde</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="w-10"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tenants as $tenant)
                        @php
                            $admin = $tenant->users->first();
                            $now = now();
                            $access = match (true) {
                                $tenant->subscription_active_until && $now->lt($tenant->subscription_active_until)
                                    => ['label' => 'Assinante até ' . $tenant->subscription_active_until->format('d/m/y'), 'class' => 'bg-emerald-500/10 text-emerald-400'],
                                $tenant->trial_ends_at && $now->lt($tenant->trial_ends_at)
                                    => ['label' => 'Trial · ' . $now->diffInDays($tenant->trial_ends_at) . 'd restantes', 'class' => 'bg-amber-500/10 text-amber-400'],
                                default => ['label' => 'Vencido', 'class' => 'bg-red-500/10 text-red-400'],
                            };
                        @endphp
                        <tr class="border-b border-white/5 last:border-0 hover:bg-white/[0.03] transition cursor-pointer"
                            onclick="window.location='{{ route('dev.tenants.edit', $tenant) }}'">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 shrink-0 rounded-full bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 flex items-center justify-center text-xs font-semibold">
                                        {{ mb_substr($tenant->name, 0, 1) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-medium truncate">{{ $tenant->name }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ $tenant->subdomain }}.{{ config('ardesk.base_domain') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($admin)
                                    <div class="text-slate-200 truncate max-w-[180px]">{{ $admin->name }}</div>
                                    <div class="text-xs text-slate-500 truncate max-w-[180px]">{{ $admin->email }}</div>
                                @else
                                    <span class="text-xs text-slate-600">Sem admin</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-400">
                                {{ $tenant->business_type ?: '—' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-white/5 text-slate-400">
                                    {{ ucfirst($tenant->plan_tier) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-xs font-medium px-2.5 py-1 rounded-full whitespace-nowrap {{ $access['class'] }}">
                                    {{ $access['label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right tabular-nums text-slate-300">
                                {{ $tenant->customers_count }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-500 whitespace-nowrap">
                                {{ $tenant->created_at->format('d/m/Y') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span @class([
                                    'text-xs font-medium px-2.5 py-1 rounded-full whitespace-nowrap' => true,
                                    'bg-emerald-500/10 text-emerald-400' => $tenant->status === 'active',
                                    'bg-red-500/10 text-red-400' => $tenant->status === 'suspended',
                                ])>{{ $tenant->status === 'active' ? 'Ativo' : 'Suspenso' }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-10 text-center text-sm text-slate-500">Nenhum lojista cadastrado ainda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
