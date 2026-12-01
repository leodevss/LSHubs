<div>
    <div class="mb-6">
        <a href="{{ route('admin.appointments.index') }}" class="text-sm text-slate-500 hover:text-slate-700 transition">&larr; Agendamentos</a>
        <h1 class="text-2xl font-semibold tracking-tight mt-2">Novo agendamento</h1>
        <p class="text-sm text-slate-500 mt-1">Pra registrar um agendamento combinado por telefone, WhatsApp ou pessoalmente.</p>
    </div>

    <div class="max-w-lg space-y-4">
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5 space-y-4">
            <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Serviço e profissional</h2>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-sm text-slate-500 block mb-1.5">Serviço</label>
                    <select wire:model.live="selectedServiceId" class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 px-3.5 py-2.5 text-sm">
                        <option value="">Escolha...</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}">{{ $service->name }}</option>
                        @endforeach
                    </select>
                    @error('selectedServiceId') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm text-slate-500 block mb-1.5">Profissional</label>
                    <select wire:model.live="selectedProfessionalId" class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 px-3.5 py-2.5 text-sm">
                        <option value="">Escolha...</option>
                        @foreach ($professionals as $professional)
                            <option value="{{ $professional->id }}">{{ $professional->name }}</option>
                        @endforeach
                    </select>
                    @error('selectedProfessionalId') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        @if ($selectedServiceId && $selectedProfessionalId)
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5">
                <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Horário</h2>

                @error('selectedSlotStartsAt') <p class="text-sm text-red-600 mb-3">{{ $message }}</p> @enderror

                @if (empty($slotsByDate))
                    <p class="text-sm text-slate-500">Nenhum horário disponível nos próximos dias com esse profissional.</p>
                @else
                    <div class="relative" x-data="{
                            atEnd: false,
                            checkEnd() { this.atEnd = $refs.dayScroller.scrollLeft + $refs.dayScroller.clientWidth >= $refs.dayScroller.scrollWidth - 4; },
                            scrollNext() { $refs.dayScroller.scrollBy({ left: 200, behavior: 'smooth' }); }
                         }" x-init="checkEnd()">
                    <div x-ref="dayScroller" @scroll="checkEnd()" class="flex gap-2 overflow-x-auto pb-1" style="scrollbar-width: none;">
                        @foreach (array_keys($slotsByDate) as $date)
                            @php($carbonDate = \Illuminate\Support\Carbon::parse($date))
                            <button type="button" wire:click="selectDate('{{ $date }}')" wire:key="date-{{ $date }}"
                                    @class([
                                        'shrink-0 flex flex-col items-center justify-center rounded-xl w-14 py-2 transition',
                                        'bg-[#1f9e6b] text-white' => $date === $selectedDate,
                                        'ring-1 ring-slate-200 text-slate-500' => $date !== $selectedDate,
                                    ])>
                                <span class="text-[10px] uppercase tracking-wide font-medium">{{ $carbonDate->translatedFormat('D') }}</span>
                                <span class="text-base font-semibold leading-tight mt-0.5">{{ $carbonDate->format('d') }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="pointer-events-none absolute right-0 top-0 bottom-1 w-10 transition-opacity duration-200"
                         x-show="!atEnd" x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
                         style="background: linear-gradient(to right, transparent, #0a0e1a);"></div>
                    <button type="button" x-show="!atEnd" x-cloak @click="scrollNext()"
                            class="absolute right-0 top-1/2 -translate-y-1/2 flex h-7 w-7 items-center justify-center rounded-full bg-slate-100 text-slate-700 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                    </div>

                    @if (! empty($periodsForSelectedDate))
                        <div class="mt-4 space-y-3">
                            @foreach ($periodsForSelectedDate as $periodLabel => $periodSlots)
                                <div wire:key="period-{{ $periodLabel }}">
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1.5">{{ $periodLabel }}</h3>
                                    <div class="grid grid-cols-4 gap-2">
                                        @foreach ($periodSlots as $slot)
                                            @php($slotValue = $slot['starts_at']->toDateTimeString())
                                            <button type="button" wire:click="selectSlot('{{ $slotValue }}')" wire:key="slot-{{ $slot['starts_at']->format('Hi') }}"
                                                    @class([
                                                        'rounded-lg px-2 py-2 text-sm font-medium transition active:scale-[0.97]',
                                                        'bg-[#1f9e6b] text-white' => $selectedSlotStartsAt === $slotValue,
                                                        'ring-1 ring-slate-200 text-slate-700 hover:bg-slate-50' => $selectedSlotStartsAt !== $slotValue,
                                                    ])>
                                                {{ $slot['starts_at']->format('H:i') }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>
        @endif

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5 space-y-4">
            <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Cliente</h2>

            @if ($customer)
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-medium">{{ $customer->name }}</div>
                        <div class="text-xs text-slate-500">{{ $customer->phone ?? 'sem telefone' }}</div>
                    </div>
                    <button type="button" wire:click="changeCustomer" class="text-xs text-slate-500 hover:text-slate-700 underline transition">
                        Trocar
                    </button>
                </div>
            @else
                <div>
                    <label class="text-sm text-slate-500 block mb-1.5">CPF do cliente</label>
                    <div class="flex gap-2">
                        <input type="text" inputmode="numeric" wire:model="customerCpf" placeholder="Só números"
                               class="flex-1 rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        <button type="button" wire:click="searchCustomer" class="shrink-0 rounded-xl ring-1 ring-slate-200 px-4 py-2.5 text-sm hover:bg-slate-50 transition">
                            Buscar
                        </button>
                    </div>
                    @error('customerCpf') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>

                @if ($customerSearched)
                    <div class="space-y-3 pt-1">
                        <p class="text-xs text-slate-500">Não encontramos esse CPF -- preencha pra cadastrar um cliente novo.</p>
                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">Nome</label>
                            <input type="text" wire:model="newCustomerName"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('newCustomerName') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm text-slate-500 block mb-1.5">Telefone (WhatsApp)</label>
                            <input type="text" inputmode="numeric" wire:model="newCustomerPhone"
                                   class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('newCustomerPhone') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif
            @endif
        </div>

        <label class="flex items-center gap-3 text-sm px-1">
            <input type="checkbox" wire:model="notifyCustomer" class="rounded">
            Avisar o cliente por WhatsApp com a confirmação
        </label>

        <button type="button" wire:click="save"
                class="w-full rounded-xl bg-[#1f9e6b] text-white font-semibold py-3 text-sm hover:bg-[#188a5e] transition active:scale-[0.98]">
            Criar agendamento
        </button>
    </div>
</div>
