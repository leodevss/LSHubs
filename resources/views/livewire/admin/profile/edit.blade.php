<div x-data="{ modal: null, toast: null }"
     x-on:profile-saved.window="modal = null; toast = 'Dados pessoais salvos.'; setTimeout(() => toast = null, 2500)"
     x-on:company-saved.window="modal = null; toast = 'Dados da empresa salvos.'; setTimeout(() => toast = null, 2500)"
     x-on:password-updated.window="modal = null; toast = 'Senha atualizada.'; setTimeout(() => toast = null, 2500)">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Minha Conta</h1>
        <p class="text-sm text-slate-500 mt-1">Seus dados de acesso, a empresa e a assinatura do LSHubs.</p>
    </div>

    <div class="max-w-lg space-y-3">
        {{-- Plano: sempre visível, não é um formulário --}}
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Plano e assinatura</h2>

            @if ($tenant->hasActiveAccess())
                @if ($tenant->isOnTrial())
                    <div class="flex items-center gap-3 mb-1">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        <span class="text-sm font-semibold text-emerald-400">Período de teste ativo</span>
                    </div>
                    <p class="text-sm text-slate-400">
                        Faltam <b>{{ $tenant->trialDaysRemaining() }} dia(s)</b> do seu teste grátis
                        (até {{ $tenant->trial_ends_at->format('d/m/Y') }}).
                    </p>
                @else
                    <div class="flex items-center gap-3 mb-1">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        <span class="text-sm font-semibold text-emerald-400">Assinatura ativa</span>
                    </div>
                    <p class="text-sm text-slate-400">
                        Válida até {{ $tenant->subscription_active_until->format('d/m/Y') }}.
                    </p>
                @endif
            @else
                <div class="flex items-center gap-3 mb-1">
                    <span class="h-2 w-2 rounded-full bg-red-400"></span>
                    <span class="text-sm font-semibold text-red-400">Seu teste grátis acabou</span>
                </div>
                <p class="text-sm text-slate-400">Pague a assinatura pra voltar a usar o painel Admin. O Hub e a área do cliente continuam funcionando normalmente.</p>
            @endif

            <div class="mt-4 pt-4 border-t border-white/5">
                <div class="text-2xl font-semibold">R$ {{ number_format($tenant->monthlyPrice(), 2, ',', '.') }}<span class="text-sm text-slate-500 font-normal">/mês</span></div>

                @php($paidModules = $tenant->modules->filter(fn ($m) => (config("modules.catalog.{$m->module_key}.price") ?? 0) > 0))
                @if ($paidModules->isNotEmpty())
                    <ul class="mt-3 space-y-1">
                        @foreach ($paidModules as $module)
                            @php($moduleInfo = config("modules.catalog.{$module->module_key}"))
                            <li class="text-xs text-slate-400 flex justify-between">
                                <span>{{ $moduleInfo['label'] }}</span>
                                <span>+R$ {{ number_format($moduleInfo['price'], 2, ',', '.') }}/mês</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <a href="{{ route('admin.modules.edit') }}" class="block text-xs text-slate-500 hover:text-slate-300 transition mt-3 underline">
                    Mudar módulos
                </a>

                @if ($paymentLink)
                    <a href="{{ $paymentLink }}" target="_blank" rel="noopener"
                       class="mt-4 block text-center rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition">
                        Abrir cobrança
                    </a>
                @else
                    <button type="button" wire:click="pay" wire:loading.attr="disabled"
                            class="mt-4 rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition disabled:opacity-50">
                        Pagar assinatura
                    </button>
                @endif

                @if ($billingError)
                    <p class="text-xs text-red-400 mt-3">{{ $billingError }}</p>
                @endif
            </div>
        </div>

        {{-- Linhas de resumo -- clicar abre o modal com o formulário --}}
        <button type="button" @click="modal = 'company'"
                class="w-full flex items-center justify-between gap-3 rounded-2xl bg-white/[0.03] ring-1 ring-white/10 hover:bg-white/[0.06] backdrop-blur p-5 text-left transition">
            <div class="min-w-0">
                <div class="text-sm font-semibold">Dados da empresa</div>
                @if ($documentNumber)
                    <div class="text-xs text-slate-500 mt-1 truncate">{{ $documentNumber }}</div>
                @else
                    <div class="text-xs text-amber-400 mt-1">CNPJ/CPF não cadastrado</div>
                @endif
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 text-slate-500 shrink-0">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
        </button>

        <button type="button" @click="modal = 'profile'"
                class="w-full flex items-center justify-between gap-3 rounded-2xl bg-white/[0.03] ring-1 ring-white/10 hover:bg-white/[0.06] backdrop-blur p-5 text-left transition">
            <div class="min-w-0">
                <div class="text-sm font-semibold">Dados pessoais</div>
                <div class="text-xs text-slate-500 mt-1 truncate">{{ $name }} · {{ $email }}</div>
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 text-slate-500 shrink-0">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
        </button>

        <button type="button" @click="modal = 'password'"
                class="w-full flex items-center justify-between gap-3 rounded-2xl bg-white/[0.03] ring-1 ring-white/10 hover:bg-white/[0.06] backdrop-blur p-5 text-left transition">
            <div class="min-w-0">
                <div class="text-sm font-semibold">Segurança</div>
                <div class="text-xs text-slate-500 mt-1">Alterar senha de acesso</div>
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 text-slate-500 shrink-0">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
        </button>
    </div>

    {{-- Toast --}}
    <div x-show="toast" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed bottom-6 right-6 z-[60] rounded-xl bg-emerald-400 text-emerald-950 text-sm font-medium px-4 py-2.5 shadow-lg shadow-black/30"
         x-text="toast"></div>

    {{-- Modal --}}
    <div x-show="modal !== null" x-cloak
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm bg-black/60"
         @click.self="modal = null" @keydown.escape.window="modal = null">
        <div class="w-full max-w-md max-h-[85vh] overflow-y-auto rounded-2xl bg-[#0b0f1a] ring-1 ring-white/10 shadow-2xl">
            <div class="flex items-center justify-between px-5 py-4 border-b border-white/5">
                <h2 class="text-sm font-semibold"
                    x-text="({ company: 'Dados da empresa', profile: 'Dados pessoais', password: 'Segurança' })[modal]"></h2>
                <button type="button" @click="modal = null" class="p-1 -m-1 text-slate-500 hover:text-white transition">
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
                            <label class="text-sm text-slate-400 block mb-1.5">CNPJ ou CPF</label>
                            <input type="text" wire:model="documentNumber"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('documentNumber') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-400 block mb-1.5">Inscrição estadual</label>
                            <input type="text" wire:model="stateRegistration"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('stateRegistration') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-400 block mb-1.5">Endereço da empresa</label>
                            <input type="text" wire:model="letterheadAddress"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('letterheadAddress') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" wire:loading.attr="disabled"
                                class="w-full rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition disabled:opacity-50">
                            Salvar
                        </button>
                    </form>
                </div>

                <div x-show="modal === 'profile'">
                    <form wire:submit="saveProfile" class="space-y-4">
                        <div>
                            <label class="text-sm text-slate-400 block mb-1.5">Nome</label>
                            <input type="text" wire:model="name"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('name') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-400 block mb-1.5">E-mail</label>
                            <input type="email" wire:model="email"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('email') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" wire:loading.attr="disabled"
                                class="w-full rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition disabled:opacity-50">
                            Salvar
                        </button>
                    </form>
                </div>

                <div x-show="modal === 'password'">
                    <form wire:submit="updatePassword" class="space-y-4">
                        <div>
                            <label class="text-sm text-slate-400 block mb-1.5">Senha atual</label>
                            <input type="password" wire:model="currentPassword"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('currentPassword') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-400 block mb-1.5">Nova senha</label>
                            <input type="password" wire:model="newPassword"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('newPassword') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm text-slate-400 block mb-1.5">Confirmar nova senha</label>
                            <input type="password" wire:model="newPassword_confirmation"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        </div>

                        <button type="submit" wire:loading.attr="disabled"
                                class="w-full rounded-xl ring-1 ring-white/15 px-5 py-2.5 text-sm hover:bg-white/5 transition disabled:opacity-50">
                            Atualizar senha
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
