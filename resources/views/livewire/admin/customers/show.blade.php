<div>
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.customers.index') }}" class="text-slate-500 hover:text-slate-300 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <div class="h-12 w-12 rounded-full bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 flex items-center justify-center text-lg font-semibold">
            {{ mb_substr($customer->name, 0, 1) }}
        </div>
        <div class="flex-1">
            <h1 class="text-xl font-semibold tracking-tight">{{ $customer->name }}</h1>
            <p class="text-sm text-slate-500">{{ $customer->cpf }} · {{ $customer->phone ?? 'sem telefone' }}</p>
        </div>
        <span @class([
            'text-xs font-medium px-2.5 py-1 rounded-full' => true,
            'bg-emerald-500/10 text-emerald-400' => $customer->active,
            'bg-slate-500/10 text-slate-400' => ! $customer->active,
        ])>{{ $customer->active ? 'Ativo' : 'Inativo' }}</span>
        <button type="button" wire:click="toggleActive" class="rounded-xl ring-1 ring-white/15 px-3 py-2 text-xs hover:bg-white/5 transition">
            {{ $customer->active ? 'Desativar' : 'Ativar' }}
        </button>
        <button type="button" wire:click="deleteCustomer" wire:confirm="Excluir este cliente e todo o histórico dele (ordens de serviço, cobranças)? Isso não pode ser desfeito."
                class="rounded-xl ring-1 ring-red-900/50 text-red-400 px-3 py-2 text-xs hover:bg-red-500/10 transition">
            Excluir
        </button>
    </div>

    <div class="max-w-lg space-y-4">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-sm font-semibold mb-1">Contato e endereço</h2>
            <p class="text-xs text-slate-600 mb-3">Necessário completo pra poder enviar uma cobrança atrasada pro Serasa.</p>
            <form wire:submit="saveAddress" class="space-y-3">
                <div>
                    <label class="text-xs text-slate-400 block mb-1">Telefone</label>
                    <input type="text" wire:model="phone" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                    @error('phone') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="text-xs text-slate-400 block mb-1">Endereço</label>
                        <input type="text" wire:model="addressLine" placeholder="Rua Exemplo" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        @error('addressLine') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-xs text-slate-400 block mb-1">Número</label>
                        <input type="text" wire:model="addressNumber" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        @error('addressNumber') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="text-xs text-slate-400 block mb-1">Bairro</label>
                        <input type="text" wire:model="addressNeighborhood" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        @error('addressNeighborhood') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-xs text-slate-400 block mb-1">CEP</label>
                        <input type="text" wire:model="addressZip" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        @error('addressZip') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="text-xs text-slate-400 block mb-1">Cidade</label>
                        <input type="text" wire:model="addressCity" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="text-xs text-slate-400 block mb-1">UF</label>
                        <input type="text" wire:model="addressState" maxlength="2" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                    </div>
                </div>
                <div>
                    <button type="submit" class="rounded-xl ring-1 ring-white/15 px-4 py-2 text-sm hover:bg-white/5 transition">
                        Salvar contato
                    </button>
                    <span x-data="{ shown: false }" x-on:address-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-400 ml-2">Salvo!</span>
                </div>
            </form>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-sm font-semibold mb-3">Contrato</h2>

            @if ($customer->contract_path)
                <div class="flex items-center gap-3 rounded-xl bg-black/20 ring-1 ring-white/10 px-4 py-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5 text-red-400 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    <a href="{{ $customer->contractUrl() }}" target="_blank" rel="noopener" class="text-sm flex-1 hover:underline">
                        Ver contrato atual
                    </a>
                    <button type="button" wire:click="removeContract" wire:confirm="Remover o contrato deste cliente?"
                            class="text-xs text-red-400 hover:text-red-300 transition">Remover</button>
                </div>
            @else
                <p class="text-sm text-slate-500 mb-3">Nenhum contrato enviado ainda.</p>
            @endif

            <form wire:submit="uploadContract" class="mt-3">
                <input type="file" wire:model="contract" accept="application/pdf"
                       class="text-sm text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-sm file:text-slate-200">
                @error('contract') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                <div wire:loading wire:target="contract" class="text-xs text-slate-500 mt-1">Enviando...</div>

                <button type="submit" class="mt-3 rounded-xl bg-slate-100 text-slate-950 font-medium px-4 py-2 text-sm hover:bg-white transition">
                    Enviar {{ $customer->contract_path ? 'novo' : '' }} contrato (PDF)
                </button>
                <span x-data="{ shown: false }" x-on:contract-uploaded.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-400 ml-2">Enviado!</span>
            </form>

            <form wire:submit="saveDates" class="mt-4 pt-4 border-t border-white/5">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-slate-400 block mb-1.5">Início do contrato</label>
                        <input type="date" wire:model="contractStartedAt"
                               class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        @error('contractStartedAt') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-xs text-slate-400 block mb-1.5">Término do contrato</label>
                        <input type="date" wire:model="contractEndsAt"
                               class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        @error('contractEndsAt') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="text-xs text-slate-400 block mb-1.5">Valor mensal (R$)</label>
                        <input type="text" wire:model="contractMonthlyValue" placeholder="300.00"
                               class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        @error('contractMonthlyValue') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-600 mt-1">Usado para pré-preencher o valor ao gerar as parcelas mensais.</p>
                    </div>
                </div>
                <button type="submit" class="mt-3 rounded-xl ring-1 ring-white/15 px-4 py-2 text-sm hover:bg-white/5 transition">
                    Salvar dados do contrato
                </button>
                <span x-data="{ shown: false }" x-on:dates-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-400 ml-2">Salvo!</span>
            </form>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
            <div class="flex items-center justify-between p-4 pb-0">
                <h2 class="text-sm font-semibold">Ordens de Serviço</h2>
                <a href="{{ route('admin.service-orders.create', ['customer' => $customer->id]) }}" class="text-xs text-emerald-400 hover:text-emerald-300 transition">
                    + Nova OS
                </a>
            </div>
            @forelse ($serviceOrders as $order)
                <a href="{{ route('admin.service-orders.show', $order) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-white/[0.03] transition {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                    <div class="min-w-0 flex-1 text-sm text-slate-300 truncate">{{ $order->description }}</div>
                    @if ($order->attachment_path)
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4 text-red-400 shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    @endif
                    <div class="text-xs text-slate-500 shrink-0">{{ str_replace('_', ' ', ucfirst($order->status)) }}</div>
                </a>
            @empty
                <p class="text-sm text-slate-500 p-4">Nenhuma ordem de serviço.</p>
            @endforelse
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-sm font-semibold mb-1">Gerar parcelas mensais</h2>
            @if ($asaasConfigured)
                <p class="text-xs text-emerald-400 mb-3">Asaas conectado — cada parcela vira uma cobrança de verdade (boleto/PIX), com baixa automática quando o cliente pagar.</p>
            @else
                <p class="text-xs text-slate-500 mb-3">Cria as cobranças de uma vez (organização interna, sem cobrança automática ainda — configure o Asaas no menu ao lado pra ativar).</p>
            @endif
            <form wire:submit="generateInstallments" class="grid grid-cols-3 gap-2">
                <div>
                    <label class="text-xs text-slate-400 block mb-1">Valor (R$)</label>
                    <input type="text" wire:model="installmentAmount" placeholder="150.00" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                    @error('installmentAmount') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs text-slate-400 block mb-1">Parcelas</label>
                    <input type="number" wire:model="installmentCount" min="1" max="60" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                    @error('installmentCount') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs text-slate-400 block mb-1">Dia venc.</label>
                    <input type="number" wire:model="installmentDueDay" min="1" max="28" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                    @error('installmentDueDay') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
                @if ($asaasConfigured)
                    <div class="col-span-3">
                        <label class="text-xs text-slate-400 block mb-1">Forma de pagamento</label>
                        <select wire:model="billingType" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                            <option value="BOLETO">Boleto</option>
                            <option value="PIX">PIX</option>
                            <option value="UNDEFINED">Cliente escolhe</option>
                        </select>
                    </div>
                @endif
                <div class="col-span-3">
                    <button type="submit" class="mt-1 rounded-xl bg-slate-100 text-slate-950 font-medium px-4 py-2 text-sm hover:bg-white transition">
                        Gerar parcelas
                    </button>
                    <span x-data="{ shown: false }" x-on:installments-generated.window="shown = true; setTimeout(() => shown = false, 2500)" x-show="shown" x-cloak class="text-sm text-emerald-400 ml-2">Cobranças criadas!</span>
                </div>
            </form>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
            <h2 class="text-sm font-semibold p-4 pb-0">Cobranças</h2>
            @forelse ($invoices as $invoice)
                <div class="px-4 py-3 {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                    <div class="flex items-center gap-3">
                        <div class="text-sm flex-1">R$ {{ number_format($invoice->amount, 2, ',', '.') }}</div>
                        @if ($invoice->asaas_payment_link)
                            <a href="{{ $invoice->asaas_payment_link }}" target="_blank" rel="noopener" class="text-xs text-sky-400 hover:text-sky-300 transition">
                                Ver cobrança
                            </a>
                        @elseif ($asaasConfigured && $invoice->status !== 'pago')
                            <button type="button" wire:click="syncInvoiceToAsaas({{ $invoice->id }})" wire:loading.attr="disabled" wire:target="syncInvoiceToAsaas({{ $invoice->id }})"
                                    class="text-xs text-slate-400 hover:text-slate-200 transition disabled:opacity-50">
                                Gerar no Asaas
                            </button>
                        @endif
                        <div class="text-xs text-slate-500">{{ $invoice->due_date->format('d/m/Y') }}</div>
                        <span @class([
                            'text-xs font-medium px-2 py-0.5 rounded-full' => true,
                            'bg-emerald-500/10 text-emerald-400' => $invoice->status === 'pago',
                            'bg-amber-500/10 text-amber-400' => $invoice->status === 'pendente',
                            'bg-red-500/10 text-red-400' => $invoice->status === 'atrasado',
                        ])>{{ ucfirst($invoice->status) }}</span>
                    </div>

                    @if ($invoice->dunning_requested_at)
                        <p class="text-xs text-orange-400 mt-1.5">Enviado pro Serasa em {{ $invoice->dunning_requested_at->format('d/m/Y') }}.</p>
                    @elseif ($invoice->isEligibleForDunning())
                        <button type="button" wire:click="sendToSerasa({{ $invoice->id }})"
                                wire:confirm="Enviar esta cobrança pro Serasa? O Asaas vai notificar o cliente antes, conforme exige a lei, mas isso é uma ação séria contra o CPF dele. Confirma?"
                                wire:loading.attr="disabled" wire:target="sendToSerasa({{ $invoice->id }})"
                                class="text-xs text-orange-400 hover:text-orange-300 transition mt-1.5 disabled:opacity-50">
                            Enviar pro Serasa
                        </button>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500 p-4">Nenhuma cobrança.</p>
            @endforelse
        </div>
    </div>
</div>
