<div>
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.quotes.index') }}" class="text-slate-500 hover:text-slate-300 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <h1 class="text-2xl font-semibold tracking-tight">Novo Orçamento</h1>
    </div>

    <div class="max-w-2xl space-y-4">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Dados da empresa (aparecem no PDF)</h2>
            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-3">
                    <label class="text-xs text-slate-400 block mb-1">Endereço</label>
                    <input type="text" wire:model="letterheadAddress" placeholder="Rua Exemplo, 123 - Bairro, Cidade - UF"
                           class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                </div>
                <div>
                    <label class="text-xs text-slate-400 block mb-1">CNPJ</label>
                    <input type="text" wire:model="documentNumber" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                </div>
                <div class="col-span-2">
                    <label class="text-xs text-slate-400 block mb-1">Inscrição Estadual</label>
                    <input type="text" wire:model="stateRegistration" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                </div>
            </div>
            <button type="button" wire:click="saveCompanyInfo" class="mt-3 rounded-xl ring-1 ring-white/15 px-4 py-2 text-sm hover:bg-white/5 transition">
                Salvar dados da empresa
            </button>
            <span x-data="{ shown: false }" x-on:company-info-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-400 ml-2">Salvo!</span>
        </div>

        <form wire:submit="save" class="space-y-4">
            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
                <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Cliente</h2>

                <div class="mb-3">
                    <label class="text-xs text-slate-400 block mb-1">Cliente cadastrado (opcional)</label>
                    <select wire:model="customerId" wire:change="selectCustomer" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        <option value="">Prospect (ainda não é cliente)</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="text-xs text-slate-400 block mb-1">Nome</label>
                        <input type="text" wire:model="clientName" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        @error('clientName') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-xs text-slate-400 block mb-1">Local</label>
                        <input type="text" wire:model="clientLocation" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="text-xs text-slate-400 block mb-1">Contato</label>
                        <input type="text" wire:model="clientContact" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
                <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Itens</h2>

                <div class="space-y-2">
                    @foreach ($items as $index => $item)
                        <div class="grid grid-cols-12 gap-2 items-start">
                            <div class="col-span-6">
                                @if ($index === 0)<label class="text-xs text-slate-400 block mb-1">Descrição</label>@endif
                                <input type="text" wire:model="items.{{ $index }}.description" placeholder="Serviço ou peça"
                                       class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                                @error("items.{$index}.description") <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-2">
                                @if ($index === 0)<label class="text-xs text-slate-400 block mb-1">Qtd.</label>@endif
                                <input type="text" wire:model="items.{{ $index }}.quantity" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                                @error("items.{$index}.quantity") <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-3">
                                @if ($index === 0)<label class="text-xs text-slate-400 block mb-1">Valor unit. (R$)</label>@endif
                                <input type="text" wire:model="items.{{ $index }}.unitPrice" placeholder="0,00" class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                                @error("items.{$index}.unitPrice") <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-1 flex items-end h-full pb-1.5">
                                <button type="button" wire:click="removeItem({{ $index }})" class="text-slate-500 hover:text-red-400 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" wire:click="addItem" class="mt-3 text-xs text-emerald-400 hover:text-emerald-300 transition">
                    + Adicionar item
                </button>
            </div>

            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
                <label class="text-xs text-slate-400 block mb-1">Observações (opcional)</label>
                <textarea wire:model="notes" rows="3" placeholder="Condições de pagamento, prazo, garantia..."
                          class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm resize-none"></textarea>
            </div>

            <button type="submit" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition">
                Criar orçamento
            </button>
        </form>
    </div>
</div>
