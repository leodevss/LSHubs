@php
    $card = 'rounded-3xl bg-white ring-1 ring-neutral-200/70 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]';
    $input = 'w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 px-3.5 py-2.5 text-[16px] sm:text-sm focus:bg-white focus:ring-2 focus:ring-emerald-400/40 focus:outline-none transition';
    $label = 'block text-[12px] font-bold text-neutral-500 mb-1.5';
    $primary = 'inline-flex items-center justify-center gap-2 rounded-2xl bg-[#1f9e6b] px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-emerald-900/15 hover:bg-[#188a5e] transition disabled:opacity-60';
    $ghost = 'inline-flex items-center justify-center gap-2 rounded-2xl bg-white ring-1 ring-neutral-200 px-4 py-2.5 text-sm font-bold text-neutral-700 hover:bg-neutral-50 transition';
    $pill = 'shrink-0 inline-flex items-center gap-2 rounded-full bg-white ring-1 ring-neutral-200 px-4 py-2 text-[13px] font-bold text-neutral-700 hover:bg-neutral-50 transition';

    $tenant = \App\Support\TenantContext::current();
    $hasScheduling = $tenant->hasModule('scheduling');
    $wa = preg_replace('/\D/', '', (string) $customer->phone);
    $tabs = array_filter([
        'cobrancas' => $hasInvoicing ? 'Cobranças' : null,
        'servicos' => $hasServiceOrders ? 'Serviços' : null,
        'dados' => 'Dados e contrato',
    ]);
    $address = collect([
        trim($addressLine.($addressNumber ? ', '.$addressNumber : '')),
        $complemento,
        $addressNeighborhood,
        trim($addressCity.($addressState ? ' - '.strtoupper($addressState) : '')),
        $addressZip ? 'CEP '.$addressZip : null,
    ])->filter(fn ($p) => filled($p) && $p !== ', ')->implode(' · ');
    $addressComplete = filled($addressLine) && filled($addressNumber) && filled($addressNeighborhood) && filled($addressCity) && filled($addressState) && filled($addressZip);
    $openCount = $invoices->whereIn('status', ['pendente', 'atrasado'])->count();
@endphp
<div class="mx-auto max-w-4xl"
     x-data="{ pane: '{{ array_key_first($tabs) }}', charge: false, chargeTab: '{{ $isOneTimeSale ? 'avulsa' : 'parcelas' }}', editContact: false, editContract: false, menu: false }"
     x-effect="document.documentElement.style.overflow = charge ? 'hidden' : ''"
     x-on:installments-generated.window="charge = false; pane = 'cobrancas'"
     x-on:sale-generated.window="charge = false; pane = 'cobrancas'"
     x-on:address-saved.window="editContact = false"
     x-on:dates-saved.window="editContract = false"
     x-on:keydown.escape.window="charge = false">

    {{-- Cabeçalho --}}
    <div class="flex items-start gap-3.5">
        <a href="{{ route('admin.customers.index') }}" wire:navigate aria-label="Voltar"
           class="mt-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white ring-1 ring-neutral-200 text-neutral-500 hover:text-neutral-900 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
        </a>
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-lg font-extrabold text-white" style="background: linear-gradient(160deg, #22b07d, #0d7a5f);">
            {{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}
        </div>
        <div class="min-w-0 flex-1">
            <h1 class="text-[20px] sm:text-[24px] font-extrabold tracking-tight text-neutral-900 leading-tight line-clamp-2">{{ $customer->name }}</h1>
            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-neutral-500">
                <span class="tabular-nums">{{ $customer->formattedCpf() }}</span>
                @if ($customer->phone) <span class="text-neutral-300">·</span> <span class="tabular-nums">{{ $customer->phone }}</span> @endif
                @unless ($customer->active)
                    <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-bold text-neutral-500">Inativo</span>
                @endunless
                @if ($isOneTimeSale)
                    <span class="rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-bold text-violet-700">Venda avulsa</span>
                @endif
            </div>
        </div>
        <div class="relative shrink-0" @click.outside="menu = false">
            <button type="button" @click="menu = ! menu" aria-label="Mais opções" class="flex h-10 w-10 items-center justify-center rounded-full bg-white ring-1 ring-neutral-200 text-neutral-500 hover:text-neutral-900 transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><circle cx="5" cy="12" r="1.8" /><circle cx="12" cy="12" r="1.8" /><circle cx="19" cy="12" r="1.8" /></svg>
            </button>
            <div x-show="menu" x-cloak x-transition class="absolute right-0 top-12 z-30 w-52 rounded-2xl bg-white py-1.5 text-sm shadow-xl ring-1 ring-neutral-200">
                @if ($hasServiceOrders)
                    <a href="{{ route('admin.service-orders.create', ['customer' => $customer->id]) }}" wire:navigate class="block px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-50">Nova ordem de serviço</a>
                @endif
                @if ($hasScheduling)
                    <a href="{{ route('admin.appointments.create', ['customer' => $customer->id]) }}" wire:navigate class="block px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-50">Agendar horário</a>
                @endif
                <button type="button" wire:click="toggleActive" @click="menu = false" class="w-full px-4 py-2 text-left font-semibold text-neutral-700 hover:bg-neutral-50">{{ $customer->active ? 'Desativar cliente' : 'Reativar cliente' }}</button>
                <div class="my-1 h-px bg-neutral-100"></div>
                <button type="button" wire:click="deleteCustomer" wire:confirm="Excluir este cliente e todo o histórico dele (ordens de serviço, cobranças)? Isso não pode ser desfeito."
                        class="w-full px-4 py-2 text-left font-semibold text-red-600 hover:bg-red-50">Excluir cliente</button>
            </div>
        </div>
    </div>

    {{-- Ações --}}
    <div class="mt-5 flex gap-2 overflow-x-auto -mx-1 px-1 pb-1" style="scrollbar-width: none;">
        @if ($hasInvoicing)
            <button type="button" @click="charge = true" class="shrink-0 inline-flex items-center gap-2 rounded-full bg-[#1f9e6b] px-4 py-2 text-[13px] font-bold text-white shadow-md shadow-emerald-900/15 hover:bg-[#188a5e] transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                Nova cobrança
            </button>
        @endif
        @if ($wa)
            <a href="https://wa.me/{{ strlen($wa) <= 11 ? '55'.$wa : $wa }}" target="_blank" rel="noopener" class="{{ $pill }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#25D366" class="h-4 w-4"><path d="M12.04 2c-5.46 0-9.9 4.44-9.9 9.9 0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.87 9.87 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.44 9.9-9.9 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm5.78 14.13c-.24.68-1.4 1.32-1.93 1.37-.5.05-.98.24-3.34-.7-2.85-1.14-4.62-4.07-4.76-4.26-.14-.19-1.14-1.51-1.14-2.88 0-1.37.72-2.04.97-2.32.25-.28.55-.35.73-.35.19 0 .37 0 .53.01.17.01.4-.06.62.48.24.58.81 2 .88 2.14.07.14.12.31.02.5-.1.19-.15.31-.29.48-.14.17-.3.37-.43.5-.14.14-.29.29-.13.57.17.28.75 1.24 1.61 2.01 1.11 1 2.04 1.31 2.32 1.45.28.14.44.12.6-.07.17-.19.71-.83.9-1.11.19-.29.38-.24.63-.14.26.1 1.65.78 1.93.92.28.14.47.21.53.33.07.12.07.68-.17 1.36Z" /></svg>
                WhatsApp
            </a>
        @endif
        <a href="{{ route('admin.leo', ['cliente' => $customer->id]) }}" wire:navigate class="{{ $pill }} !pl-1">
            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full">
            Perguntar ao Léo
        </a>
    </div>

    {{-- Resumo financeiro --}}
    @if ($hasInvoicing && $invoices->isNotEmpty())
        <div class="mt-5 grid grid-cols-3 gap-2.5 sm:gap-3">
            @foreach ([
                ['Em aberto', $billing['pendente'], 'bg-amber-400', 'text-neutral-900'],
                ['Atrasado', $billing['atrasado'], 'bg-red-500', $billing['atrasado_count'] > 0 ? 'text-red-600' : 'text-neutral-900'],
                ['Recebido', $billing['recebido'], 'bg-emerald-500', 'text-neutral-900'],
            ] as [$statLabel, $statValue, $dot, $color])
                <div class="{{ $card }} px-3.5 py-3 sm:px-5 sm:py-4">
                    <div class="flex items-center gap-1.5 text-[11.5px] sm:text-[12px] font-bold text-neutral-500">
                        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $dot }}"></span>{{ $statLabel }}
                    </div>
                    <div class="mt-1 truncate text-[15px] sm:text-[20px] font-extrabold tracking-tight tabular-nums {{ $color }}">
                        <span class="text-[11px] sm:text-[13px] font-bold text-neutral-400">R$</span> {{ number_format($statValue, 2, ',', '.') }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Abas --}}
    @if (count($tabs) > 1)
        <div class="sticky top-[60px] z-20 -mx-4 mt-6 bg-[#f7f8fb]/95 px-4 py-2 backdrop-blur lg:top-0">
            <div class="flex rounded-2xl bg-white p-1 ring-1 ring-neutral-200">
                @foreach ($tabs as $key => $tabLabel)
                    <button type="button" @click="pane = '{{ $key }}'" :class="pane === '{{ $key }}' ? 'bg-neutral-900 text-white shadow-sm' : 'text-neutral-500 hover:text-neutral-800'"
                            class="flex-1 rounded-xl py-2 text-[13px] font-bold transition">
                        {{ $tabLabel }}
                        @if ($key === 'cobrancas' && $openCount)
                            <span class="ml-1 rounded-full bg-amber-400 px-1.5 text-[10.5px] font-extrabold text-amber-950">{{ $openCount }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mt-4 space-y-4">
        {{-- COBRANÇAS --}}
        @if ($hasInvoicing)
            <section x-show="pane === 'cobrancas'" id="cobrancas" class="{{ $card }} overflow-hidden"
                     x-data="{ shown: false }" x-on:invoices-deleted.window="shown = true; setTimeout(() => shown = false, 2000)">
                <div class="flex items-center justify-between gap-3 px-5 sm:px-6 pt-5 pb-3">
                    <h2 class="text-[16px] font-extrabold text-neutral-900">Cobranças</h2>
                    <div class="flex items-center gap-3">
                        <span x-show="shown" x-transition x-cloak class="text-xs font-bold text-emerald-700">Apagadas!</span>
                        @if ($invoices->contains('status', 'pendente'))
                            <button type="button" wire:click="deleteAllPendingInvoices"
                                    wire:confirm="Apagar todas as cobranças pendentes deste cliente ({{ $invoices->where('status', 'pendente')->count() }})? Cobranças já pagas ou atrasadas não são afetadas. Use isso se gerou as parcelas errado."
                                    wire:loading.attr="disabled" wire:target="deleteAllPendingInvoices"
                                    class="text-[12px] font-semibold text-neutral-400 hover:text-red-600 transition disabled:opacity-50">
                                Apagar pendentes
                            </button>
                        @endif
                    </div>
                </div>
                @forelse ($invoiceGroups as $group)
                    @if ($group['is_group'])
                        <div wire:key="invoice-group-{{ $group['key'] }}" class="border-t border-neutral-100" x-data="{ open: {{ $group['key'] === $justGeneratedGroupId ? 'true' : 'false' }} }">
                            <button type="button" @click="open = ! open" class="flex w-full items-center gap-3 px-5 sm:px-6 py-4 text-left hover:bg-neutral-50 transition">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-[15px] font-extrabold tabular-nums text-neutral-900">R$ {{ number_format($group['total'], 2, ',', '.') }}</span>
                                        @if ($group['has_overdue'])
                                            <span class="rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-bold text-red-600">Atrasado</span>
                                        @elseif ($group['paid_count'] === $group['invoices']->count())
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700">Concluído</span>
                                        @else
                                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-700">Em andamento</span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 truncate text-[12.5px] text-neutral-500">{{ $group['invoices']->count() }} parcelas{{ $group['description'] ? ' · '.$group['description'] : '' }}</div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="flex w-full max-w-[220px] gap-1">
                                            @foreach ($group['invoices'] as $parcelaInvoice)
                                                <span @class([
                                                    'h-1.5 flex-1 rounded-full',
                                                    'bg-emerald-500' => $parcelaInvoice->status === 'pago',
                                                    'bg-neutral-200' => $parcelaInvoice->status === 'pendente',
                                                    'bg-red-400' => $parcelaInvoice->status === 'atrasado',
                                                ])></span>
                                            @endforeach
                                        </div>
                                        <span class="shrink-0 text-[11.5px] font-semibold text-neutral-400">{{ $group['paid_count'] }}/{{ $group['invoices']->count() }} pagas</span>
                                    </div>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-neutral-400 transition-transform" :class="open && 'rotate-180'"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </button>
                            <div x-show="open" x-collapse x-cloak class="bg-neutral-50/70">
                                @foreach ($group['invoices'] as $invoice)
                                    @include('livewire.admin.customers._invoice-row', ['invoice' => $invoice])
                                @endforeach
                            </div>
                        </div>
                    @else
                        @include('livewire.admin.customers._invoice-row', ['invoice' => $group['invoices']->first()])
                    @endif
                @empty
                    <div class="border-t border-neutral-100 px-6 py-10 text-center">
                        <p class="text-sm font-semibold text-neutral-700">Nenhuma cobrança ainda.</p>
                        <p class="mt-1 text-[13px] text-neutral-500">Gere as mensalidades do contrato ou cobre uma venda avulsa.</p>
                        <button type="button" @click="charge = true" class="{{ $primary }} mt-4">Gerar cobrança</button>
                    </div>
                @endforelse
            </section>
        @endif

        {{-- SERVIÇOS --}}
        @if ($hasServiceOrders)
            <section x-show="pane === 'servicos'" x-cloak class="{{ $card }} overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 sm:px-6 pt-5 pb-3">
                    <h2 class="text-[16px] font-extrabold text-neutral-900">Ordens de serviço</h2>
                    <a href="{{ route('admin.service-orders.create', ['customer' => $customer->id]) }}" wire:navigate class="text-[13px] font-bold text-emerald-700 hover:text-emerald-900">+ Nova</a>
                </div>
                @forelse ($serviceOrders as $order)
                    <a href="{{ route('admin.service-orders.show', $order) }}" wire:navigate class="flex items-center gap-3 border-t border-neutral-100 px-5 sm:px-6 py-3.5 hover:bg-neutral-50 transition">
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-neutral-800">{{ $order->description }}</div>
                            <div class="text-[12px] text-neutral-400">{{ $order->created_at->format('d/m/Y') }}</div>
                        </div>
                        <span class="shrink-0 rounded-full bg-neutral-100 px-2.5 py-1 text-[11.5px] font-bold text-neutral-600">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
                    </a>
                @empty
                    <p class="border-t border-neutral-100 px-6 py-8 text-center text-sm text-neutral-500">Nenhuma ordem de serviço.</p>
                @endforelse
            </section>
        @endif

        {{-- DADOS E CONTRATO --}}
        <div x-show="pane === 'dados'" @if (array_key_first($tabs) !== 'dados') x-cloak @endif class="space-y-4">
            <section class="{{ $card }} p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-[16px] font-extrabold text-neutral-900">Contato e endereço</h2>
                    <button type="button" x-show="! editContact" @click="editContact = true" class="text-[13px] font-bold text-emerald-700 hover:text-emerald-900">Editar</button>
                </div>

                <dl x-show="! editContact" class="mt-4 space-y-3 text-sm">
                    <div class="flex gap-4"><dt class="w-20 shrink-0 text-neutral-400">Telefone</dt><dd class="font-semibold text-neutral-800">{{ $phone ?: '—' }}</dd></div>
                    <div class="flex gap-4"><dt class="w-20 shrink-0 text-neutral-400">Endereço</dt><dd class="font-semibold text-neutral-800">{{ $address ?: '—' }}</dd></div>
                    @unless ($addressComplete)
                        <p class="rounded-xl bg-amber-50 px-3 py-2 text-[12.5px] text-amber-800">Endereço incompleto: precisa dele completo pra mandar cobrança atrasada pro Serasa.</p>
                    @endunless
                </dl>

                <form x-show="editContact" x-cloak wire:submit="saveAddress" class="mt-4 space-y-3">
                    <div>
                        <label class="{{ $label }}">Telefone</label>
                        <input type="text" wire:model="phone" class="{{ $input }}">
                        @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-3 gap-2.5">
                        <div class="col-span-2">
                            <label class="{{ $label }}">Endereço</label>
                            <input type="text" wire:model="addressLine" placeholder="Rua Exemplo" class="{{ $input }}">
                            @error('addressLine') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}">Número</label>
                            <input type="text" wire:model="addressNumber" class="{{ $input }}">
                            @error('addressNumber') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="{{ $label }}">Complemento</label>
                        <input type="text" wire:model="complemento" placeholder="Apto, bloco, sala... (opcional)" class="{{ $input }}">
                        @error('complemento') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="{{ $label }}">Bairro</label>
                            <input type="text" wire:model="addressNeighborhood" class="{{ $input }}">
                            @error('addressNeighborhood') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}">CEP</label>
                            <input type="text" wire:model="addressZip" inputmode="numeric" class="{{ $input }}">
                            @error('addressZip') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2.5">
                        <div class="col-span-2">
                            <label class="{{ $label }}">Cidade</label>
                            <input type="text" wire:model="addressCity" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="{{ $label }}">UF</label>
                            <input type="text" wire:model="addressState" maxlength="2" class="{{ $input }} uppercase">
                        </div>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveAddress" class="{{ $primary }}">Salvar</button>
                        <button type="button" @click="editContact = false" class="{{ $ghost }}">Cancelar</button>
                    </div>
                </form>
            </section>

            <section class="{{ $card }} p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-[16px] font-extrabold text-neutral-900">Contrato</h2>
                    <button type="button" x-show="! editContract" @click="editContract = true" class="text-[13px] font-bold text-emerald-700 hover:text-emerald-900">Editar</button>
                </div>

                <dl x-show="! editContract" class="mt-4 space-y-3 text-sm">
                    @if ($customer->is_one_time_sale)
                        <div class="flex gap-4"><dt class="w-20 shrink-0 text-neutral-400">Tipo</dt><dd class="font-semibold text-neutral-800">Venda avulsa (sem mensalidade)</dd></div>
                    @else
                        <div class="flex gap-4"><dt class="w-20 shrink-0 text-neutral-400">Período</dt>
                            <dd class="font-semibold text-neutral-800">
                                @if ($customer->contract_started_at || $customer->contract_ends_at)
                                    {{ optional($customer->contract_started_at)->format('d/m/Y') ?? '—' }} até {{ optional($customer->contract_ends_at)->format('d/m/Y') ?? '—' }}
                                    @if (($left = $this->remainingContractMonths()) > 0)
                                        <span class="ml-1 font-normal text-neutral-400">· faltam {{ $left }} {{ $left === 1 ? 'mês' : 'meses' }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div class="flex gap-4"><dt class="w-20 shrink-0 text-neutral-400">Mensal</dt><dd class="font-semibold text-neutral-800 tabular-nums">{{ $customer->contract_monthly_value !== null ? 'R$ '.number_format((float) $customer->contract_monthly_value, 2, ',', '.') : '—' }}</dd></div>
                    @endif
                </dl>

                <form x-show="editContract" x-cloak wire:submit="saveDates" class="mt-4">
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl bg-neutral-50 px-4 py-3 ring-1 ring-neutral-200">
                        <span>
                            <span class="block text-sm font-bold text-neutral-800">Venda avulsa</span>
                            <span class="block text-[12px] text-neutral-500">Comprou algo pontual, sem mensalidade.</span>
                        </span>
                        <input type="checkbox" wire:model.live="isOneTimeSale" class="peer sr-only">
                        <span class="relative inline-flex h-6 w-11 shrink-0 rounded-full bg-neutral-300 transition peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-[1.375rem]"></span>
                    </label>

                    @unless ($isOneTimeSale)
                        <div class="mt-3 grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="{{ $label }}">Início</label>
                                <input type="date" wire:model="contractStartedAt" class="{{ $input }}">
                                @error('contractStartedAt') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">Término</label>
                                <input type="date" wire:model="contractEndsAt" class="{{ $input }}">
                                @error('contractEndsAt') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-2">
                                <label class="{{ $label }}">Valor mensal (R$)</label>
                                <input type="text" wire:model="contractMonthlyValue" inputmode="decimal" placeholder="300.00" class="{{ $input }}">
                                @error('contractMonthlyValue') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endunless
                    <div class="mt-4 flex items-center gap-2">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveDates" class="{{ $primary }}">Salvar</button>
                        <button type="button" @click="editContract = false" class="{{ $ghost }}">Cancelar</button>
                    </div>
                </form>

                {{-- PDF do contrato --}}
                <div class="mt-5 border-t border-neutral-100 pt-4"
                     x-data="{ sent: false }" x-on:contract-uploaded.window="sent = true; setTimeout(() => sent = false, 2200)">
                    <form wire:submit="uploadContract" class="flex flex-wrap items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            @if ($customer->contract_path)
                                <a href="{{ $customer->contractUrl() }}" target="_blank" rel="noopener" class="text-sm font-bold text-neutral-800 hover:underline">Contrato em PDF</a>
                                <button type="button" wire:click="removeContract" wire:confirm="Remover o contrato deste cliente?" class="ml-2 text-[12px] font-semibold text-neutral-400 hover:text-red-600">Remover</button>
                            @else
                                <span class="text-sm font-semibold text-neutral-500">Nenhum PDF enviado</span>
                            @endif
                            <span x-show="sent" x-cloak class="ml-2 text-[12px] font-bold text-emerald-700">Enviado!</span>
                            @error('contract') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <label class="{{ $ghost }} cursor-pointer !py-2 text-[13px]">
                            <span wire:loading.remove wire:target="contract">{{ $customer->contract_path ? 'Trocar PDF' : 'Enviar PDF' }}</span>
                            <span wire:loading wire:target="contract">Carregando...</span>
                            <input type="file" wire:model="contract" accept="application/pdf" class="sr-only">
                        </label>
                        @if ($contract)
                            <button type="submit" wire:loading.attr="disabled" wire:target="uploadContract" class="{{ $primary }} !py-2 text-[13px]">Salvar PDF</button>
                        @endif
                    </form>
                </div>
            </section>
        </div>

        @unless ($hasInvoicing)
            <p class="text-center text-[12.5px] text-neutral-400">
                Pra gerar cobranças, ative o módulo Cobranças em <a href="{{ route('admin.modules.edit') }}" wire:navigate class="font-semibold text-emerald-700 hover:underline">Módulos</a>.
            </p>
        @endunless
    </div>

    {{-- Nova cobrança (janela) --}}
    @if ($hasInvoicing)
        <div x-show="charge" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/45 sm:items-center sm:p-6" @click.self="charge = false" x-transition.opacity>
            <div class="flex max-h-[92dvh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl" x-show="charge" x-transition>
                <div class="flex items-center justify-between gap-3 px-5 pt-5 sm:px-6">
                    <div>
                        <h2 class="text-[18px] font-extrabold text-neutral-900">Nova cobrança</h2>
                        <p class="text-[12.5px] text-neutral-500">
                            {{ $asaasConfigured ? 'Vira boleto/PIX no Asaas, com baixa automática.' : 'Fica registrada aqui (conecte o Asaas pra virar boleto/PIX).' }}
                        </p>
                    </div>
                    <button type="button" @click="charge = false" aria-label="Fechar" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-100 text-neutral-500 hover:text-neutral-900">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                @unless ($isOneTimeSale)
                    <div class="mx-5 mt-4 flex rounded-2xl bg-neutral-100 p-1 sm:mx-6">
                        <button type="button" @click="chargeTab = 'parcelas'" :class="chargeTab === 'parcelas' ? 'bg-white text-neutral-900 shadow-sm' : 'text-neutral-500'" class="flex-1 rounded-xl py-2 text-[13px] font-bold transition">Mensalidades</button>
                        <button type="button" @click="chargeTab = 'avulsa'" :class="chargeTab === 'avulsa' ? 'bg-white text-neutral-900 shadow-sm' : 'text-neutral-500'" class="flex-1 rounded-xl py-2 text-[13px] font-bold transition">Venda avulsa</button>
                    </div>
                @endunless

                <div class="overflow-y-auto px-5 pb-5 pt-4 sm:px-6 sm:pb-6">
                    {{-- Mensalidades do contrato --}}
                    <form x-show="chargeTab === 'parcelas'" wire:submit="generateInstallments" class="space-y-3">
                        @if ($customer->contract_ends_at)
                            @php($remaining = $this->remainingContractMonths())
                            <p class="rounded-xl bg-emerald-50 px-3.5 py-2.5 text-[12.5px] text-emerald-900">
                                @if ($remaining > 0)
                                    Faltam <b>{{ $remaining }} {{ $remaining === 1 ? 'mês' : 'meses' }}</b> até o fim do contrato ({{ $customer->contract_ends_at->format('d/m/Y') }}). Já deixei preenchido.
                                @else
                                    O contrato termina em {{ $customer->contract_ends_at->format('d/m/Y') }}, antes da data escolhida.
                                @endif
                            </p>
                        @endif
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="{{ $label }}">Valor mensal (R$)</label>
                                <input type="text" wire:model="installmentAmount" inputmode="decimal" placeholder="150.00" class="{{ $input }}">
                                @error('installmentAmount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">Quantos meses</label>
                                <input type="number" wire:model="installmentCount" min="1" max="60" class="{{ $input }}">
                                @error('installmentCount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="{{ $asaasConfigured ? '' : 'col-span-2' }}">
                                <label class="{{ $label }}">1ª vence em</label>
                                <input type="date" wire:model.live="firstInstallmentDueDate" class="{{ $input }}">
                                @error('firstInstallmentDueDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            @if ($asaasConfigured)
                                <div>
                                    <label class="{{ $label }}">Pagamento</label>
                                    <select wire:model="billingType" class="{{ $input }}">
                                        <option value="BOLETO">Boleto</option>
                                        <option value="PIX">PIX</option>
                                        <option value="UNDEFINED">Cliente escolhe</option>
                                    </select>
                                </div>
                            @endif
                        </div>
                        <p class="text-[12px] text-neutral-400">Uma cobrança por mês a partir da 1ª data. Contrato em andamento? Gere só os meses que faltam.</p>
                        <button type="submit" wire:loading.attr="disabled" wire:target="generateInstallments" class="{{ $primary }} w-full !py-3">
                            <span wire:loading.remove wire:target="generateInstallments">Gerar mensalidades</span>
                            <span wire:loading wire:target="generateInstallments">Gerando...</span>
                        </button>
                    </form>

                    {{-- Venda avulsa --}}
                    <form x-show="chargeTab === 'avulsa'" x-cloak wire:submit="generateSale" class="space-y-3">
                        <div>
                            <label class="{{ $label }}">O que foi vendido</label>
                            <input type="text" wire:model="saleDescription" placeholder="Ex.: Split 12.000 BTUs + instalação" class="{{ $input }}">
                            @error('saleDescription') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="{{ $label }}">Valor total (R$)</label>
                                <input type="text" wire:model.live.debounce.400ms="saleTotalAmount" inputmode="decimal" placeholder="1800.00" class="{{ $input }}">
                                @error('saleTotalAmount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">Em quantas vezes</label>
                                <input type="number" wire:model.live="saleInstallmentCount" min="1" max="60" class="{{ $input }}">
                                @error('saleInstallmentCount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="{{ $asaasConfigured ? '' : 'col-span-2' }}">
                                <label class="{{ $label }}">1ª vence em</label>
                                <input type="date" wire:model.live="saleFirstDueDate" class="{{ $input }}">
                                @error('saleFirstDueDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            @if ($asaasConfigured)
                                <div>
                                    <label class="{{ $label }}">Pagamento</label>
                                    <select wire:model="saleBillingType" class="{{ $input }}">
                                        <option value="BOLETO">Boleto</option>
                                        <option value="PIX">PIX</option>
                                        <option value="UNDEFINED">Cliente escolhe</option>
                                    </select>
                                </div>
                            @endif
                        </div>

                        @php($preview = $this->installmentPreview())
                        @if (count($preview) > 1)
                            <div class="rounded-2xl bg-neutral-50 px-4 py-3 ring-1 ring-neutral-200">
                                <div class="mb-2 flex items-center justify-between text-[12px] font-bold text-neutral-500">
                                    <span>{{ count($preview) }} parcelas</span>
                                    <span class="tabular-nums text-neutral-800">Total R$ {{ number_format(collect($preview)->sum('amount'), 2, ',', '.') }}</span>
                                </div>
                                <div class="max-h-40 space-y-1 overflow-y-auto">
                                    @foreach ($preview as $i => $installment)
                                        <div class="flex items-center justify-between text-[12.5px]">
                                            <span class="text-neutral-500">{{ $i + 1 }}ª · {{ $installment['due_date']->format('d/m/Y') }}</span>
                                            <span class="font-semibold tabular-nums text-neutral-800">R$ {{ number_format($installment['amount'], 2, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <button type="submit" wire:loading.attr="disabled" wire:target="generateSale" class="{{ $primary }} w-full !py-3">
                            <span wire:loading.remove wire:target="generateSale">{{ count($preview) > 1 ? 'Gerar '.count($preview).' parcelas' : 'Gerar cobrança' }}</span>
                            <span wire:loading wire:target="generateSale">Gerando...</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Aviso de salvo --}}
    <div x-data="{ toast: '' }"
         x-on:address-saved.window="toast = 'Contato salvo'; setTimeout(() => toast = '', 2200)"
         x-on:dates-saved.window="toast = 'Contrato salvo'; setTimeout(() => toast = '', 2200)"
         x-on:installments-generated.window="toast = 'Cobranças criadas'; setTimeout(() => toast = '', 2400)"
         x-on:sale-generated.window="toast = 'Cobrança criada'; setTimeout(() => toast = '', 2400)"
         x-show="toast" x-cloak x-transition
         class="fixed bottom-24 lg:bottom-6 left-1/2 z-[60] -translate-x-1/2 inline-flex items-center gap-2 rounded-full bg-neutral-900 px-4 py-2.5 text-sm font-bold text-white shadow-xl">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4 text-emerald-400"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
        <span x-text="toast"></span>
    </div>
</div>
