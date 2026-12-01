<div x-data="{ modal: null, toast: null }"
     x-on:profile-saved.window="modal = null; toast = 'Dados pessoais salvos.'; setTimeout(() => toast = null, 2500)"
     x-on:company-saved.window="modal = null; toast = 'Dados da empresa salvos.'; setTimeout(() => toast = null, 2500)"
     x-on:password-updated.window="modal = null; toast = 'Senha atualizada.'; setTimeout(() => toast = null, 2500)">
    @include('livewire.admin.settings._tabs')

    @php
        if ($tenant->isLifetime()) {
            $accountStatus = ['Vitalício', 'ok'];
        } elseif ($tenant->isOnTrial()) {
            $accountStatus = ['Teste grátis', 'info'];
        } elseif ($tenant->hasActiveAccess()) {
            $accountStatus = ['Assinatura ativa', 'ok'];
        } else {
            $accountStatus = ['Assinatura vencida', 'warn'];
        }
        $trialTotal = 14;
        $trialLeft = $tenant->isOnTrial() ? $tenant->trialDaysRemaining() : 0;
        $rows = [
            ['company', 'Dados da empresa', $documentNumber ?: null, $documentNumber ? null : 'CNPJ/CPF não cadastrado', 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21'],
            ['profile', 'Dados pessoais', $name.' · '.$email, null, 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z'],
            ['password', 'Segurança', 'Alterar senha de acesso', null, 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z'],
        ];
    @endphp

    @include('livewire.admin.settings._header', [
        'icon' => 'user-circle',
        'title' => 'Minha conta',
        'subtitle' => 'Sua assinatura do LSHubs, os dados da empresa e o seu acesso.',
        'status' => $accountStatus,
    ])

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="min-w-0 space-y-4">
            {{-- Plano e assinatura --}}
            <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Plano e assinatura</p>
                        <p class="mt-1 text-xl font-semibold">{{ $tenant->planName() }}</p>
                        @if ($tenant->isLifetime())
                            <p class="mt-1 text-sm text-slate-500">Plano vitalício: acesso liberado sem mensalidade e sem data de vencimento.</p>
                        @elseif ($tenant->isOnTrial())
                            <p class="mt-1 text-sm text-slate-500">
                                Faltam <b>{{ $trialLeft }} dia(s)</b> do seu teste grátis
                                (até {{ $tenant->trial_ends_at->format('d/m/Y') }}).
                            </p>
                        @elseif ($tenant->hasActiveAccess())
                            <p class="mt-1 text-sm text-slate-500">Assinatura ativa, válida até <b>{{ $tenant->subscription_active_until->format('d/m/Y') }}</b>.</p>
                        @else
                            <p class="mt-1 text-sm font-medium text-red-600">Seu teste grátis acabou.</p>
                            <p class="text-sm text-slate-500">Pague a assinatura pra voltar a usar o painel Admin. O Hub e a área do cliente continuam funcionando normalmente.</p>
                        @endif
                    </div>
                    <div class="text-right">
                        @if ($tenant->isLifetime())
                            <p class="text-2xl font-bold">Vitalício</p>
                        @else
                            <p class="text-2xl font-bold tracking-tight">R$ {{ number_format($tenant->monthlyPrice(), 2, ',', '.') }}<span class="text-sm font-normal text-slate-500">/mês</span></p>
                        @endif
                    </div>
                </div>

                @if ($tenant->isOnTrial())
                    <div class="px-5 pb-5 sm:px-6">
                        <div class="h-2 overflow-hidden rounded-full bg-neutral-100">
                            <div class="h-full rounded-full" style="width: {{ max(4, min(100, (int) round(($trialTotal - $trialLeft) / $trialTotal * 100))) }}%; background-color: {{ $trialLeft <= 2 ? '#f59e0b' : '#10b981' }};"></div>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-400">Teste de {{ $trialTotal }} dias</p>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2 border-t border-neutral-100 px-5 py-3.5 sm:px-6">
                    @forelse ($tenant->modules as $module)
                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">{{ config("modules.catalog.{$module->module_key}.label") }}</span>
                    @empty
                        <span class="text-xs text-slate-500">Só a página com seus links, sem módulos.</span>
                    @endforelse
                    <a href="{{ route('admin.modules.edit') }}" class="ml-auto text-xs font-semibold text-emerald-700 hover:underline">Mudar módulos</a>
                </div>

                @unless ($tenant->isLifetime())
                    <div class="border-t border-neutral-100 bg-neutral-50/70 p-5 sm:p-6">
                        @if ($paymentLink)
                            <a href="{{ $paymentLink }}" target="_blank" rel="noopener"
                               class="block rounded-xl px-5 py-3 text-center text-sm font-semibold text-white transition hover:brightness-110" style="background-color: #0d7a5f;">
                                Abrir cobrança
                            </a>
                            <p class="mt-2 text-center text-xs text-slate-500">PIX ou boleto. Assim que pagar, o acesso é liberado sozinho.</p>
                        @else
                            {{-- Mensal ou anual (paga 10 meses, leva 12) --}}
                            <p class="mb-3 text-sm font-semibold">{{ $tenant->hasActiveAccess() && ! $tenant->isOnTrial() ? 'Renovar assinatura' : 'Assinar agora' }}</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <button type="button" wire:click="pay('mensal')" wire:loading.attr="disabled" wire:target="pay"
                                        class="rounded-xl bg-white px-4 py-3.5 text-left ring-1 ring-neutral-200 transition hover:ring-neutral-300 disabled:opacity-50">
                                    <span class="block text-sm font-semibold text-neutral-900">Pagar mensal</span>
                                    <span class="block text-xs text-slate-500">R$ {{ number_format($tenant->monthlyPrice(), 2, ',', '.') }} por mês</span>
                                </button>
                                <button type="button" wire:click="pay('anual')" wire:loading.attr="disabled" wire:target="pay"
                                        class="relative rounded-xl px-4 py-3.5 text-left text-white transition hover:brightness-110 disabled:opacity-50" style="background-color: #0d7a5f;">
                                    <span class="absolute -top-2 right-3 rounded-full bg-amber-400 px-2 py-0.5 text-[10.5px] font-extrabold text-amber-950">2 meses grátis</span>
                                    <span class="block text-sm font-semibold">Pagar anual</span>
                                    <span class="block text-xs text-white/80">R$ {{ number_format($tenant->yearlyPrice(), 2, ',', '.') }} por 12 meses</span>
                                </button>
                            </div>
                            <p wire:loading wire:target="pay" class="mt-2 text-xs text-slate-500">Gerando sua cobrança...</p>
                        @endif

                        @if ($billingError)
                            <p class="mt-3 rounded-xl bg-red-50 px-3.5 py-2.5 text-xs text-red-700 ring-1 ring-red-200">
                                {{ $billingError }}
                                @if ($billingErrorIsMissingDocument)
                                    <button type="button" @click="modal = 'company'" class="font-semibold underline hover:text-red-800 transition">Cadastre agora</button>
                                @endif
                            </p>
                        @endif
                    </div>
                @endunless
            </section>

            {{-- Dados -- clicar abre o formulário --}}
            <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                @foreach ($rows as [$rowModal, $rowTitle, $rowDesc, $rowWarn, $rowIcon])
                    <button type="button" @click="modal = '{{ $rowModal }}'"
                            class="flex w-full items-center gap-4 px-5 py-4 text-left transition hover:bg-neutral-50 {{ ! $loop->last ? 'border-b border-neutral-100' : '' }}">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-neutral-100 text-neutral-500">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $rowIcon }}" /></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold">{{ $rowTitle }}</span>
                            @if ($rowWarn)
                                <span class="mt-0.5 flex items-center gap-1.5 text-xs font-medium text-amber-700"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>{{ $rowWarn }}</span>
                            @else
                                <span class="mt-0.5 block truncate text-xs text-slate-500">{{ $rowDesc }}</span>
                            @endif
                        </span>
                        <span class="shrink-0 text-xs font-semibold text-emerald-700">Editar</span>
                    </button>
                @endforeach
            </section>
        </div>

        <aside class="space-y-4">
            <div class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-base font-semibold text-white" style="background-color: #0d7a5f;">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold">{{ $name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $email }}</p>
                    </div>
                </div>
                <dl class="mt-4 space-y-2 border-t border-neutral-100 pt-4 text-[13px]">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Empresa</dt><dd class="truncate font-medium">{{ $tenant->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Cliente desde</dt><dd class="font-medium">{{ $tenant->created_at?->format('m/Y') }}</dd></div>
                </dl>
            </div>
            @include('livewire.admin.settings._tip', ['title' => 'Bom saber', 'items' => [
                'O CNPJ ou CPF da empresa é usado na cobrança da assinatura e nos orçamentos.',
                'Se a assinatura vencer, só o painel trava: o Hub e a área do cliente continuam no ar.',
            ]])
        </aside>
    </div>

    {{-- Toast --}}
    <div x-show="toast" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed bottom-24 lg:bottom-6 right-6 z-[60] rounded-xl bg-emerald-400 text-emerald-950 text-sm font-medium px-4 py-2.5 shadow-lg shadow-black/30"
         x-text="toast"></div>

    {{-- Modal --}}
    <div x-show="modal !== null" x-cloak
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm bg-black/60"
         @click.self="modal = null" @keydown.escape.window="modal = null">
        <div class="w-full max-w-md max-h-[85vh] overflow-y-auto rounded-2xl bg-white ring-1 ring-slate-200 shadow-2xl">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-semibold"
                    x-text="({ company: 'Dados da empresa', profile: 'Dados pessoais', password: 'Segurança' })[modal]"></h2>
                <button type="button" @click="modal = null" class="p-1 -m-1 text-slate-500 hover:text-slate-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5">
                <div x-show="modal === 'company'">
                    <form wire:submit="saveCompany" class="space-y-4">
                        <p class="text-xs text-slate-500 -mt-1">Usados na cobrança da assinatura e em orçamentos/notas.</p>

                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">CNPJ ou CPF</label>
                            <input type="text" wire:model="documentNumber"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('documentNumber') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">Inscrição estadual</label>
                            <input type="text" wire:model="stateRegistration"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('stateRegistration') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">Endereço da empresa</label>
                            <input type="text" wire:model="letterheadAddress"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('letterheadAddress') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" wire:loading.attr="disabled"
                                class="w-full rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm hover:bg-[#188a5e] transition disabled:opacity-50">
                            Salvar
                        </button>
                    </form>
                </div>

                <div x-show="modal === 'profile'">
                    <form wire:submit="saveProfile" class="space-y-4">
                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">Nome</label>
                            <input type="text" wire:model="name"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('name') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">E-mail</label>
                            <input type="email" wire:model="email"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('email') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" wire:loading.attr="disabled"
                                class="w-full rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm hover:bg-[#188a5e] transition disabled:opacity-50">
                            Salvar
                        </button>
                    </form>
                </div>

                <div x-show="modal === 'password'">
                    <form wire:submit="updatePassword" class="space-y-4">
                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">Senha atual</label>
                            <input type="password" wire:model="currentPassword"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('currentPassword') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">Nova senha</label>
                            <input type="password" wire:model="newPassword"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('newPassword') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">Confirmar nova senha</label>
                            <input type="password" wire:model="newPassword_confirmation"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        </div>

                        <button type="submit" wire:loading.attr="disabled"
                                class="w-full rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm hover:bg-[#188a5e] transition disabled:opacity-50">
                            Atualizar senha
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
