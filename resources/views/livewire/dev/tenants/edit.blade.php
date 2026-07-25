<div>
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('dev.tenants.index') }}" class="text-slate-500 hover:text-slate-300 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <div class="h-12 w-12 rounded-full bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 flex items-center justify-center text-lg font-semibold">
            {{ mb_substr($tenant->name, 0, 1) }}
        </div>
        <div class="flex-1">
            <h1 class="text-xl font-semibold tracking-tight">{{ $tenant->name }}</h1>
            <p class="text-sm text-slate-500">{{ $tenant->subdomain }}.{{ config('ardesk.base_domain') }}</p>
        </div>
        <span @class([
            'text-xs font-medium px-2.5 py-1 rounded-full' => true,
            'bg-emerald-500/10 text-emerald-400' => $tenant->status === 'active',
            'bg-red-500/10 text-red-400' => $tenant->status === 'suspended',
        ])>{{ $tenant->status === 'active' ? 'Ativo' : 'Suspenso' }}</span>
        <button type="button" wire:click="toggleStatus"
                wire:confirm="{{ $tenant->status === 'active' ? 'Suspender este lojista? O Hub e o Admin dele vão parar de funcionar até você reativar.' : 'Reativar este lojista?' }}"
                @class([
                    'rounded-xl px-3 py-2 text-xs transition ring-1' => true,
                    'ring-red-900/50 text-red-400 hover:bg-red-500/10' => $tenant->status === 'active',
                    'ring-emerald-900/50 text-emerald-400 hover:bg-emerald-500/10' => $tenant->status === 'suspended',
                ])>
            {{ $tenant->status === 'active' ? 'Suspender' : 'Reativar' }}
        </button>
    </div>

    @php
        $now = now();
        $access = match (true) {
            $tenant->subscription_active_until && $now->lt($tenant->subscription_active_until)
                => ['label' => 'Assinatura ativa até ' . $tenant->subscription_active_until->format('d/m/Y'), 'class' => 'text-emerald-400'],
            $tenant->trial_ends_at && $now->lt($tenant->trial_ends_at)
                => ['label' => 'Em trial · termina em ' . $tenant->trial_ends_at->format('d/m/Y') . ' (' . $now->diffInDays($tenant->trial_ends_at) . ' dias)', 'class' => 'text-amber-400'],
            default => ['label' => 'Acesso vencido', 'class' => 'text-red-400'],
        };
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Contato</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Admin</dt>
                    <dd class="text-right truncate">{{ $admin?->name ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">E-mail</dt>
                    <dd class="text-right truncate">{{ $admin?->email ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">WhatsApp</dt>
                    <dd class="text-right">{{ $tenant->whatsapp_sender_number ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Tipo de negócio</dt>
                    <dd class="text-right">{{ $tenant->business_type ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Cliente desde</dt>
                    <dd class="text-right">{{ $tenant->created_at->format('d/m/Y') }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Assinatura</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Acesso</dt>
                    <dd class="text-right font-medium {{ $access['class'] }}">{{ $access['label'] }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Mensalidade</dt>
                    <dd class="text-right">R$ {{ number_format($monthlyPrice, 2, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Asaas configurado</dt>
                    <dd class="text-right">{{ $tenant->hasAsaasConfigured() ? 'Sim' : 'Não' }}</dd>
                </div>
                <div class="pt-1">
                    <dt class="text-slate-500 mb-1.5">Módulos ativos</dt>
                    <dd class="flex flex-wrap gap-1.5 justify-end">
                        @forelse ($moduleLabels as $label)
                            <span class="text-xs px-2 py-0.5 rounded-full bg-white/5 text-slate-300">{{ $label }}</span>
                        @empty
                            <span class="text-xs text-slate-600">Nenhum</span>
                        @endforelse
                    </dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Uso da plataforma</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Clientes cadastrados</dt>
                    <dd class="text-right tabular-nums">{{ $tenant->customers_count }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Ordens de serviço</dt>
                    <dd class="text-right tabular-nums">{{ $tenant->service_orders_count }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Cobranças geradas</dt>
                    <dd class="text-right tabular-nums">{{ $tenant->invoices_count }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Hub Digital</dt>
                    <dd class="text-right">
                        <a href="{{ $tenant->publicUrl('portal.hub') }}" target="_blank" rel="noopener" class="text-sky-400 hover:text-sky-300 transition">Ver Hub &rarr;</a>
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    <form wire:submit="save" class="max-w-lg rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-4">
        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Editar</h2>
        <div>
            <label class="text-sm text-slate-400 block mb-1.5">Nome da loja</label>
            <input type="text" wire:model="name"
                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
            @error('name') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-sm text-slate-400 block mb-1.5">Subdomínio</label>
            <div class="flex items-center rounded-xl ring-1 ring-white/10 focus-within:ring-emerald-400/40 overflow-hidden transition">
                <input type="text" wire:model="subdomain"
                       class="flex-1 bg-black/20 focus:outline-none px-3.5 py-2.5 text-sm">
                <span class="px-3.5 py-2.5 text-sm text-slate-500 bg-black/30 border-l border-white/10">.{{ config('ardesk.base_domain') }}</span>
            </div>
            @error('subdomain') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
            <p class="text-xs text-slate-600 mt-1.5">Cuidado: mudar isso troca o endereço que os clientes usam pra acessar o Hub.</p>
        </div>

        <div>
            <label class="text-sm text-slate-400 block mb-1.5">Plano</label>
            <select wire:model="planTier" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 px-3.5 py-2.5 text-sm">
                <option value="standard">Standard</option>
                <option value="premium">Premium</option>
            </select>
        </div>

        <div class="flex items-center gap-3 pt-1">
            <button type="submit" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition">
                Salvar
            </button>
            <span x-data="{ shown: false }" x-on:tenant-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-400">Salvo!</span>
        </div>
    </form>
</div>
