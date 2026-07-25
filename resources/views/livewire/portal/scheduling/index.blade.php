<div class="mt-4" x-data="{ confirmingSlot: null, confirmingCancelId: null }" wire:loading.class="opacity-60" wire:target="selectService,selectProfessional,selectDate,book,backTo,confirmIdentity,confirmReturning,cancel">
    <a href="{{ route('portal.hub') }}" class="text-xs opacity-60 hover:opacity-100 transition inline-block mb-3">&larr; Voltar</a>
    <h1 class="text-lg font-medium mb-1">Agendamento</h1>
    <p class="text-sm opacity-60 mb-2">Escolha o serviço, o profissional e o horário. A confirmação é imediata.</p>

    @if ($myAppointments->isEmpty())
        <button type="button" wire:click="openViewAppointmentsModal" class="text-xs underline opacity-60 hover:opacity-100 transition">
            Já agendou antes? Ver meus agendamentos
        </button>
    @endif

    <div class="mb-4"></div>

    @if ($justBookedLabel)
        <div class="ardesk-fade-up rounded-2xl px-4 py-4 mb-5 flex items-center gap-3"
             style="box-shadow: inset 0 0 0 1px color-mix(in srgb, #34d399 30%, transparent); background: color-mix(in srgb, #34d399 10%, transparent);">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-emerald-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </span>
            <div>
                <div class="text-sm font-semibold text-emerald-400">Agendado com sucesso!</div>
                <div class="text-xs text-emerald-400/80 mt-0.5">{{ $justBookedLabel }}</div>
            </div>
        </div>
    @endif

    @if ($myAppointments->isNotEmpty())
        <div class="mb-6">
            <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5">Seus agendamentos</h2>
            <div class="space-y-2">
                @foreach ($myAppointments as $appointment)
                    <div class="rounded-xl px-4 py-3 flex items-center gap-3"
                         style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full"
                              style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4.5 w-4.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0V11.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5" />
                            </svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium">{{ $appointment->starts_at->translatedFormat('d \d\e M') }} às {{ $appointment->starts_at->format('H:i') }}</div>
                            <div class="text-xs opacity-60">
                                {{ $appointment->service?->name ?? 'Serviço' }}
                                @if ($appointment->professional)
                                    &middot; {{ $appointment->professional->name }}
                                @endif
                            </div>
                        </div>
                        <button type="button" @click="confirmingCancelId = {{ $appointment->id }}"
                                class="text-xs font-medium px-3 py-1.5 rounded-full shrink-0 transition"
                                style="background-color: color-mix(in srgb, #f87171 15%, transparent); color: #f87171;">
                            Cancelar
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5">Marcar novo horário</h2>

    {{-- Progress bar --}}
    <div class="flex items-center gap-1.5 mb-4">
        @for ($n = 1; $n <= 3; $n++)
            <div class="h-1 flex-1 rounded-full transition-colors duration-300"
                 style="background-color: {{ $step >= $n ? $theme['button'] : 'color-mix(in srgb, '.$theme['foreground'].' 12%, transparent)' }};"></div>
        @endfor
    </div>

    {{-- Breadcrumb of choices made so far -- tapping one jumps back to redo it --}}
    @if ($step >= 2 && $selectedService)
        <div class="flex flex-wrap items-center gap-1.5 mb-4 text-xs">
            <button type="button" wire:click="backTo(1)"
                    class="rounded-full px-3 py-1.5 transition hover:brightness-110"
                    style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
                {{ $selectedService->name }}
            </button>
            @if ($step >= 3 && $selectedProfessional)
                <span class="opacity-30">/</span>
                <button type="button" wire:click="backTo(2)"
                        class="rounded-full px-3 py-1.5 transition hover:brightness-110"
                        style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
                    {{ $selectedProfessional->name }}
                </button>
            @endif
        </div>
    @endif

    @error('slot') <p class="text-sm text-red-400 mb-4">{{ $message }}</p> @enderror

    {{-- Step 1: serviço --}}
    @if ($step === 1)
        @if ($services->isEmpty())
            <p class="text-sm opacity-50">Nenhum serviço disponível no momento.</p>
        @else
            <div class="space-y-2">
                @foreach ($services as $index => $service)
                    @php $delay = $index * 50; @endphp
                    <button type="button" wire:click="selectService({{ $service->id }})"
                            style="animation-delay: {{ $delay }}ms; box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                            class="ardesk-fade-up w-full flex items-center justify-between gap-3 rounded-xl px-4 py-3.5 text-left transition hover:brightness-110 active:scale-[0.98]">
                        <div class="min-w-0">
                            <div class="text-sm font-medium">{{ $service->name }}</div>
                            <div class="text-xs opacity-60 mt-0.5">
                                {{ $service->duration_minutes }} min
                                @if ($service->price)
                                    &middot; R$ {{ number_format($service->price, 2, ',', '.') }}
                                @endif
                            </div>
                            @if ($service->description)
                                <div class="text-xs opacity-50 mt-1">{{ $service->description }}</div>
                            @endif
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 opacity-50 shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                @endforeach
            </div>
        @endif
    @endif

    {{-- Step 2: profissional --}}
    @if ($step === 2)
        @if ($professionals->isEmpty())
            <p class="text-sm opacity-50">Nenhum profissional disponível no momento.</p>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach ($professionals as $index => $professional)
                    @php $delay = $index * 50; @endphp
                    <button type="button" wire:click="selectProfessional({{ $professional->id }})"
                            style="animation-delay: {{ $delay }}ms; box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                            class="ardesk-fade-up flex flex-col items-center gap-2 rounded-2xl px-3 py-4 transition hover:brightness-110 active:scale-[0.97]">
                        @if ($professional->photoUrl())
                            <img src="{{ $professional->photoUrl() }}" class="h-14 w-14 rounded-full object-cover ring-1 ring-white/10">
                        @else
                            <div class="h-14 w-14 rounded-full flex items-center justify-center text-base font-semibold"
                                 style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                                {{ mb_substr($professional->name, 0, 1) }}
                            </div>
                        @endif
                        <span class="text-xs font-medium text-center">{{ $professional->name }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    @endif

    {{-- Step 3: horário --}}
    @if ($step === 3)
        @if (empty($slotsByDate))
            <p class="text-sm opacity-50">Nenhum horário disponível nos próximos dias com esse profissional.</p>
        @else
            {{-- Horizontal day picker -- one date at a time reads far calmer
                 than every open day stacked with its own full slot list.
                 Weekday abbreviation always shows (not swapped for
                 "Hoje/Amanhã") so scanning the row for a specific day of
                 the week -- e.g. "sexta" -- never looks like it's missing.
                 A thin divider marks the start of a new month for anyone
                 scrolling ahead to book further out. --}}
            <div class="relative" x-data="{
                    atEnd: false,
                    checkEnd() { this.atEnd = $refs.dayScroller.scrollLeft + $refs.dayScroller.clientWidth >= $refs.dayScroller.scrollWidth - 4; },
                    scrollNext() { $refs.dayScroller.scrollBy({ left: 220, behavior: 'smooth' }); }
                 }" x-init="checkEnd()">
                <div x-ref="dayScroller" @scroll="checkEnd()" class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1" style="scrollbar-width: none;">
                    @php($previousMonth = null)
                    @foreach (array_keys($slotsByDate) as $date)
                    @php($carbonDate = \Illuminate\Support\Carbon::parse($date))
                    @if ($previousMonth !== null && $carbonDate->month !== $previousMonth)
                        <div class="shrink-0 flex flex-col items-center justify-center gap-1 px-1" wire:key="month-divider-{{ $date }}">
                            <span class="text-[9px] uppercase tracking-wide font-medium opacity-40">{{ $carbonDate->translatedFormat('M') }}</span>
                            <div class="w-px h-8" style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent);"></div>
                        </div>
                    @endif
                    @php($previousMonth = $carbonDate->month)
                    <button type="button" wire:click="selectDate('{{ $date }}')" wire:key="date-{{ $date }}"
                            class="shrink-0 flex flex-col items-center justify-center rounded-2xl w-16 py-2.5 transition"
                            style="{{ $date === $selectedDate
                                ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';'
                                : 'box-shadow: inset 0 0 0 1px color-mix(in srgb, '.$theme['foreground'].' 12%, transparent); opacity: 0.75;' }}">
                        <span class="text-[10px] uppercase tracking-wide font-medium">{{ $carbonDate->translatedFormat('D') }}</span>
                        <span class="text-lg font-semibold leading-tight mt-0.5">{{ $carbonDate->format('d') }}</span>
                    </button>
                    @endforeach
                </div>

                {{-- Right-edge fade + arrow -- without either of these, a row
                     that's scrollable but shows no scrollbar just looks like
                     it ends where it's visually cut off. --}}
                <div class="pointer-events-none absolute right-0 top-0 bottom-1 w-10 transition-opacity duration-200"
                     x-show="!atEnd" x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
                     style="background: linear-gradient(to right, transparent, {{ $theme['background'] }});"></div>
                <button type="button" x-show="!atEnd" x-cloak @click="scrollNext()"
                        class="absolute right-0 top-1/2 -translate-y-1/2 flex h-7 w-7 items-center justify-center rounded-full transition"
                        style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); color: {{ $theme['foreground'] }};">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            </div>

            @if (! empty($periodsForSelectedDate))
                <div class="mt-5 space-y-4">
                    @foreach ($periodsForSelectedDate as $periodLabel => $periodSlots)
                        <div wire:key="period-{{ $periodLabel }}">
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide opacity-45 mb-2">{{ $periodLabel }}</h3>
                            <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                                @foreach ($periodSlots as $slot)
                                    <button type="button" wire:key="slot-{{ $slot['starts_at']->format('Hi') }}"
                                            @click="confirmingSlot = { value: '{{ $slot['starts_at']->toDateTimeString() }}', label: '{{ $slot['starts_at']->translatedFormat('d/m') }} às {{ $slot['starts_at']->format('H:i') }}' }"
                                            class="rounded-xl px-3 py-2.5 text-sm font-medium transition hover:brightness-110 active:scale-[0.97]"
                                            style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};">
                                        {{ $slot['starts_at']->format('H:i') }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    @endif

    {{-- "Tem certeza?" modal -- replaces the native browser confirm() dialog
         (wire:confirm) with something that matches the theme. Pure Alpine
         state until they actually confirm, at which point it calls the
         real Livewire book() action. --}}
    <div x-show="confirmingSlot" x-cloak
         class="fixed inset-0 z-40 flex items-center justify-center p-4 backdrop-blur-sm" style="background-color: rgba(0,0,0,0.6);"
         @click.self="confirmingSlot = null"
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="w-full max-w-xs rounded-2xl p-6 text-center"
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             style="background-color: {{ $theme['background'] }}; color: {{ $theme['foreground'] }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent), 0 20px 60px -15px rgba(0,0,0,0.5);">
            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full mb-3"
                  style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0V11.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5" />
                </svg>
            </span>
            <p class="text-sm font-semibold mb-1">Confirmar este horário?</p>
            <p class="text-sm opacity-70 mb-1">{{ $selectedService?->name }} com {{ $selectedProfessional?->name }}</p>
            <p class="text-sm font-medium mb-5" x-text="confirmingSlot?.label"></p>
            <div class="flex gap-2">
                <button type="button" @click="confirmingSlot = null"
                        class="flex-1 rounded-xl py-2.5 text-sm transition hover:brightness-125"
                        style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);">
                    Cancelar
                </button>
                <button type="button" @click="$wire.book(confirmingSlot.value); confirmingSlot = null"
                        style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                        class="ardesk-shine flex-1 rounded-xl py-2.5 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                    Confirmar
                </button>
            </div>
        </div>
    </div>

    {{-- "Cancelar esse agendamento?" modal -- same treatment as the slot
         confirmation above, for the cancel button in "Seus agendamentos". --}}
    <div x-show="confirmingCancelId" x-cloak
         class="fixed inset-0 z-40 flex items-center justify-center p-4 backdrop-blur-sm" style="background-color: rgba(0,0,0,0.6);"
         @click.self="confirmingCancelId = null"
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="w-full max-w-xs rounded-2xl p-6 text-center"
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             style="background-color: {{ $theme['background'] }}; color: {{ $theme['foreground'] }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent), 0 20px 60px -15px rgba(0,0,0,0.5);">
            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full mb-3 bg-red-400/15 text-red-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
            <p class="text-sm font-semibold mb-5">Cancelar esse agendamento?</p>
            <div class="flex gap-2">
                <button type="button" @click="confirmingCancelId = null"
                        class="flex-1 rounded-xl py-2.5 text-sm transition hover:brightness-125"
                        style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);">
                    Voltar
                </button>
                <button type="button" @click="$wire.cancel(confirmingCancelId); confirmingCancelId = null"
                        class="flex-1 rounded-xl py-2.5 text-sm font-semibold text-white transition hover:brightness-110 active:scale-[0.98]"
                        style="background-color: #ef4444;">
                    Cancelar agendamento
                </button>
            </div>
        </div>
    </div>

    {{-- "Ver meus agendamentos" modal -- lets a returning visitor check/
         cancel what they already booked without running the whole
         pick-a-new-slot flow first just to prove who they are. --}}
    @if ($showViewAppointmentsModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm" style="background-color: rgba(0,0,0,0.6);"
             wire:click.self="closeViewAppointmentsModal">
            <div class="w-full max-w-sm rounded-2xl p-6"
                 style="background-color: {{ $theme['background'] }}; color: {{ $theme['foreground'] }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent), 0 20px 60px -15px rgba(0,0,0,0.5);">
                <div class="flex items-start justify-between gap-3 mb-1">
                    <p class="text-sm font-semibold">Ver meus agendamentos</p>
                    <button type="button" wire:click="closeViewAppointmentsModal" class="shrink-0 opacity-50 hover:opacity-100 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <p class="text-xs opacity-60 mb-4">Digite o CPF que você usou pra agendar.</p>

                <form wire:submit="viewMyAppointments" class="space-y-3">
                    <div>
                        <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="viewAppointmentsCpf" placeholder="Seu CPF" autofocus
                               class="w-full rounded-xl bg-black/20 px-4 py-3.5 text-base text-center tracking-wider placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                               style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                        @error('viewAppointmentsCpf') <p class="text-xs text-red-400 mt-1.5 text-center">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit"
                            style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                            class="ardesk-shine w-full rounded-xl font-semibold py-3.5 text-sm transition hover:brightness-110 active:scale-[0.98]">
                        Ver agendamentos
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Quick sign-up modal -- shown the moment a not-yet-logged-in visitor
         taps a slot. Kept as a sibling of everything above (not nested
         inside any ardesk-fade-up element) since a transform on an
         ancestor would confine this fixed-position overlay to that
         element's box instead of the full viewport. --}}
    @if ($pendingStartsAt)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm" style="background-color: rgba(0,0,0,0.6);"
             wire:click.self="closeIdentifyModal">
            <div class="w-full max-w-sm max-h-[85vh] overflow-y-auto rounded-2xl p-6"
                 style="background-color: {{ $theme['background'] }}; color: {{ $theme['foreground'] }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent), 0 20px 60px -15px rgba(0,0,0,0.5);">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <div class="text-sm font-semibold">{{ $selectedService?->name }} com {{ $selectedProfessional?->name }}</div>
                        <div class="text-xs opacity-60 mt-0.5">{{ $pendingSlotLabel }}</div>
                    </div>
                    <button type="button" wire:click="closeIdentifyModal" class="shrink-0 opacity-50 hover:opacity-100 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Tabs: returning customers only need CPF; new ones fill the quick form. --}}
                <div class="flex gap-1 rounded-xl p-1 mb-4"
                     style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 6%, transparent);">
                    <button type="button" wire:click="setIdentifyMode('returning')"
                            class="flex-1 rounded-lg py-2 text-xs font-medium transition"
                            style="{{ $identifyMode === 'returning' ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';' : 'opacity: 0.6;' }}">
                        Já sou cliente
                    </button>
                    <button type="button" wire:click="setIdentifyMode('new')"
                            class="flex-1 rounded-lg py-2 text-xs font-medium transition"
                            style="{{ $identifyMode === 'new' ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';' : 'opacity: 0.6;' }}">
                        Sou novo por aqui
                    </button>
                </div>

                @error('slot') <p class="text-sm text-red-400 mb-3">{{ $message }}</p> @enderror

                @if ($identifyMode === 'returning')
                    <p class="text-xs opacity-60 mb-3">Só o seu CPF -- leva 10 segundos e o horário já confirma na hora.</p>
                    <form wire:submit="confirmReturning" class="space-y-3">
                        <div>
                            <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="returningCpf" placeholder="Seu CPF" autofocus
                                   class="w-full rounded-xl bg-black/20 px-4 py-3.5 text-base text-center tracking-wider placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            @error('returningCpf') <p class="text-xs text-red-400 mt-1.5 text-center">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit"
                                style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                                class="ardesk-shine w-full rounded-xl font-semibold py-3.5 text-sm transition hover:brightness-110 active:scale-[0.98]">
                            Confirmar agendamento
                        </button>
                    </form>
                @else
                    <p class="text-xs opacity-60 mb-3">Leva 10 segundos, prometo -- e o horário já confirma na hora.</p>
                    <form wire:submit="confirmIdentity" class="space-y-3">
                        <div class="grid grid-cols-2 gap-2.5">
                            <input type="text" wire:model="identifyName" placeholder="Nome" autofocus
                                   class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            <input type="text" wire:model="identifyLastName" placeholder="Sobrenome"
                                   class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                        </div>
                        @error('identifyName') <p class="text-xs text-red-400 -mt-1.5">{{ $message }}</p> @enderror
                        @error('identifyLastName') <p class="text-xs text-red-400 -mt-1.5">{{ $message }}</p> @enderror

                        <div>
                            <input type="text" inputmode="numeric" x-mask="(99) 99999-9999" wire:model="identifyPhone" placeholder="Seu WhatsApp"
                                   class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            @error('identifyPhone') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="identifyCpf" placeholder="Seu CPF"
                                   class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            @error('identifyCpf') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit"
                                style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                                class="ardesk-shine w-full rounded-xl font-semibold py-3.5 text-sm transition hover:brightness-110 active:scale-[0.98]">
                            Confirmar agendamento
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
