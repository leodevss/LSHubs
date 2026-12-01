@php
    $access = \App\Livewire\Dev\Tenants\Index::access($tenant);
    $input = 'w-full rounded-xl border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] ring-1 ring-neutral-200 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm';
    $label = 'mb-1.5 block text-[13px] font-semibold text-neutral-800';
    $phone = preg_replace('/\D/', '', (string) $tenant->whatsapp_sender_number);
    $stats = [
        ['Clientes', $tenant->customers_count],
        ['Cobranças', $tenant->invoices_count],
        ['Ordens de serviço', $tenant->service_orders_count],
        ['Visitas no Hub'.($hubDevices ? ' · '.$hubDevices['mobile_pct'].'% celular' : ''), number_format((int) $tenant->hub_visits_count, 0, ',', '.')],
    ];
@endphp
<div>
    <x-dev.header :title="$tenant->name" :subtitle="$tenant->subdomain.'.'.config('ardesk.base_domain')" :back="route('dev.tenants.index')">
        <a href="{{ $tenant->publicUrl('portal.hub') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2.5 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-200 transition hover:ring-neutral-300">
            Ver Hub
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
        </a>
        @if ($phone)
            <a href="https://wa.me/55{{ ltrim($phone, '0') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl bg-[#25D366] px-3.5 py-2.5 text-sm font-semibold text-white transition hover:brightness-105">WhatsApp</a>
        @endif
    </x-dev.header>

    {{-- Situação --}}
    <div class="mb-4 overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
        <div class="flex flex-wrap items-center gap-4 p-5">
            @if ($tenant->logoUrl())
                <img src="{{ $tenant->logoUrl() }}" alt="" class="h-14 w-14 shrink-0 rounded-2xl object-cover ring-1 ring-neutral-200">
            @else
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-xl font-extrabold text-emerald-700">{{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <x-dev.pill :tone="$access['tone']">{{ $access['label'] }}{{ $access['detail'] ? ' · '.$access['detail'] : '' }}</x-dev.pill>
                    <x-dev.pill :tone="$tenant->status === 'active' ? 'ok' : 'bad'">{{ $tenant->status === 'active' ? 'Ativo' : 'Suspenso' }}</x-dev.pill>
                    @if ($tenant->plan_tier === 'premium')
                        <x-dev.pill tone="warn">Premium</x-dev.pill>
                    @endif
                </div>
                <p class="mt-2 text-sm text-neutral-500">
                    <b class="font-semibold text-neutral-800">{{ $tenant->planName() }}</b>
                    · {{ $tenant->isLifetime() ? 'sem mensalidade' : 'R$ '.number_format($monthlyPrice, 2, ',', '.').' por mês' }}
                    · cliente desde {{ $tenant->created_at->format('d/m/Y') }}
                </p>
            </div>
        </div>
        <div class="grid grid-cols-2 border-t border-neutral-100 sm:grid-cols-4">
            @foreach ($stats as $i => [$sLabel, $sValue])
                <div class="px-5 py-3.5 {{ $i % 2 ? 'border-l border-neutral-100' : '' }} {{ $i >= 2 ? 'border-t border-neutral-100 sm:border-t-0' : '' }} {{ $i === 2 ? 'sm:border-l' : '' }}">
                    <p class="text-[22px] font-extrabold tabular-nums text-neutral-900">{{ $sValue }}</p>
                    <p class="text-xs text-neutral-400">{{ $sLabel }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="min-w-0 space-y-4">
            {{-- O que a loja usa --}}
            <section class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <h2 class="text-[15px] font-bold">O que a loja usa</h2>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @forelse ($moduleLabels as $moduleLabel)
                        <x-dev.pill tone="ok">{{ $moduleLabel }}</x-dev.pill>
                    @empty
                        <span class="text-sm text-neutral-400">Nenhum módulo ligado (só a página de links).</span>
                    @endforelse
                </div>
                <dl class="mt-4 grid gap-2 border-t border-neutral-100 pt-4 text-sm sm:grid-cols-2">
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-neutral-50 px-3.5 py-2.5">
                        <dt class="text-neutral-500">Asaas</dt>
                        <dd><x-dev.pill :tone="$tenant->hasAsaasConfigured() ? 'ok' : 'muted'">{{ $tenant->hasAsaasConfigured() ? 'Conectado' : 'Não conectado' }}</x-dev.pill></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-neutral-50 px-3.5 py-2.5">
                        <dt class="text-neutral-500">WhatsApp da loja</dt>
                        <dd class="truncate font-medium text-neutral-800">{{ $tenant->whatsapp_sender_number ?: '—' }}</dd>
                    </div>
                </dl>
                @if ($tenant->custom_domain)
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-neutral-50 px-3.5 py-2.5 text-sm">
                        <span class="min-w-0">
                            <span class="block text-neutral-500">Domínio próprio</span>
                            <span class="block truncate font-mono text-[13px] text-neutral-800">{{ $tenant->custom_domain }}</span>
                        </span>
                        <button type="button" wire:click="alternarVerificacaoDominio"
                                wire:confirm="{{ $tenant->hasVerifiedCustomDomain() ? 'Desmarcar a verificação desse domínio?' : 'Marcar esse domínio como verificado manualmente? Confirme antes que o DNS já aponta pro IP do servidor de verdade.' }}"
                                @class(['rounded-lg px-3 py-1.5 text-xs font-semibold ring-1 transition',
                                        'bg-emerald-50 text-emerald-700 ring-emerald-200 hover:bg-emerald-100' => $tenant->hasVerifiedCustomDomain(),
                                        'bg-amber-50 text-amber-800 ring-amber-200 hover:bg-amber-100' => ! $tenant->hasVerifiedCustomDomain()])>
                            {{ $tenant->hasVerifiedCustomDomain() ? 'Verificado · desmarcar' : 'Aguardando · forçar verificação' }}
                        </button>
                    </div>
                @endif
            </section>

            {{-- Editar --}}
            <form wire:submit="save" class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                <div class="border-b border-neutral-100 px-5 py-4">
                    <h2 class="text-[15px] font-bold">Dados da loja</h2>
                </div>
                <div class="space-y-4 p-5">
                    <div>
                        <label class="{{ $label }}">Nome da loja</label>
                        <input type="text" wire:model="name" class="{{ $input }}">
                        @error('name') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Subdomínio</label>
                        <div class="flex overflow-hidden rounded-xl ring-1 ring-neutral-200 transition focus-within:ring-2 focus-within:ring-emerald-400/40">
                            <input type="text" wire:model="subdomain" class="min-w-0 flex-1 border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] focus:bg-white focus:outline-none focus:ring-0 sm:text-sm">
                            <span class="flex items-center border-l border-neutral-200 bg-neutral-100 px-3.5 text-sm text-neutral-500">.{{ config('ardesk.base_domain') }}</span>
                        </div>
                        @error('subdomain') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1.5 text-xs text-amber-700">Cuidado: mudar isso troca o endereço que os clientes usam pra acessar o Hub.</p>
                    </div>
                    <div>
                        <span class="{{ $label }}">Faixa</span>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['standard' => ['Standard', 'Com o selo "Feito com LSHubs"'], 'premium' => ['Premium', 'Sem selo, com domínio próprio']] as $tierKey => [$tierName, $tierDesc])
                                <label @class(['flex cursor-pointer items-start gap-2.5 rounded-xl p-3 ring-1 transition', 'bg-emerald-50/60 ring-emerald-300' => $planTier === $tierKey, 'ring-neutral-200 hover:ring-neutral-300' => $planTier !== $tierKey])>
                                    <input type="radio" wire:model.live="planTier" value="{{ $tierKey }}" class="mt-0.5 shrink-0">
                                    <span>
                                        <span class="block text-sm font-semibold">{{ $tierName }}</span>
                                        <span class="block text-xs text-neutral-500">{{ $tierDesc }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3 border-t border-neutral-100 bg-neutral-50/70 px-5 py-3.5">
                    <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-xl bg-[#0d7a5f] px-5 py-2.5 text-sm font-semibold text-white transition hover:brightness-110 disabled:opacity-60">Salvar</button>
                    <span x-data="{ shown: false }" x-on:tenant-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak x-transition class="text-sm font-medium text-emerald-700">Salvo!</span>
                </div>
            </form>
        </div>

        <aside class="space-y-4">
            {{-- Contato --}}
            <section class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <h2 class="text-[15px] font-bold">Responsável</h2>
                @if ($admin)
                    <div class="mt-3 flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#0d7a5f] text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ $admin->name }}</p>
                            <a href="mailto:{{ $admin->email }}" class="block truncate text-xs text-emerald-700 hover:underline">{{ $admin->email }}</a>
                        </div>
                    </div>
                @else
                    <p class="mt-2 text-sm text-neutral-400">Sem admin cadastrado.</p>
                @endif
                <dl class="mt-4 space-y-2 border-t border-neutral-100 pt-4 text-[13px]">
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Tipo de negócio</dt><dd class="font-medium">{{ $tenant->business_type ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Cadastro</dt><dd class="font-medium">{{ $tenant->created_at->format('d/m/Y') }}</dd></div>
                    @if ($tenant->trial_ends_at)
                        <div class="flex justify-between gap-3"><dt class="text-neutral-500">Fim do teste</dt><dd class="font-medium">{{ $tenant->trial_ends_at->format('d/m/Y') }}</dd></div>
                    @endif
                    @if ($tenant->subscription_active_until)
                        <div class="flex justify-between gap-3"><dt class="text-neutral-500">Pago até</dt><dd class="font-medium">{{ $tenant->subscription_active_until->format('d/m/Y') }}</dd></div>
                    @endif
                </dl>
            </section>

            {{-- Zona de risco --}}
            <section class="rounded-2xl bg-white p-5 ring-1 ring-red-100">
                <h2 class="text-[15px] font-bold text-red-700">Zona de risco</h2>
                <p class="mt-1 text-xs text-neutral-500">Suspender trava o Hub e o painel da loja até reativar. Excluir some com a loja, mas os dados ficam guardados.</p>
                <div class="mt-4 space-y-2">
                    <button type="button" wire:click="toggleStatus"
                            wire:confirm="{{ $tenant->status === 'active' ? 'Suspender este lojista? O Hub e o Admin dele vão parar de funcionar até você reativar.' : 'Reativar este lojista?' }}"
                            @class(['w-full rounded-xl px-4 py-2.5 text-sm font-semibold ring-1 transition',
                                    'text-amber-800 ring-amber-200 hover:bg-amber-50' => $tenant->status === 'active',
                                    'bg-emerald-600 text-white ring-emerald-600 hover:bg-emerald-700' => $tenant->status === 'suspended'])>
                        {{ $tenant->status === 'active' ? 'Suspender' : 'Reativar' }}
                    </button>
                    <button type="button" wire:click="excluir"
                            wire:confirm="Excluir {{ $tenant->name }}? O Hub e o Admin param na hora. Os dados ficam guardados e dá pra restaurar depois, se precisar."
                            class="w-full rounded-xl px-4 py-2.5 text-sm font-semibold text-red-600 ring-1 ring-red-200 transition hover:bg-red-50">
                        Excluir
                    </button>
                </div>
            </section>
        </aside>
    </div>
</div>
