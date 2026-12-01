@php
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $bg = $theme['background'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 10%, transparent);";
    $soft = "color: color-mix(in srgb, {$fg} 62%, transparent);";
    $primary = "background-color: {$btn}; color: {$theme['text']};";
    $field = "background-color: color-mix(in srgb, {$fg} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 16%, transparent); color: {$fg}; --tw-ring-color: {$btn};";
    $fieldClass = 'w-full h-12 rounded-2xl px-4 text-[16px] font-semibold placeholder:font-medium placeholder:opacity-40 focus:outline-none focus:ring-2 transition';
    $sheet = "background-color: {$bg}; color: {$fg}; box-shadow: 0 40px 100px -30px rgba(0,0,0,0.7);";
    $money = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');
    $months = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    $icons = [
        'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
        'sun' => 'M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z',
        'sunset' => 'M12 3v2.25M18.364 5.636l-1.591 1.591M21 12h-2.25M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 0 0-7.5 0M3 16.5h18M6 20.25h12',
        'moon' => 'M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z',
    ];
    $periodIcon = ['Manhã' => 'sun', 'Tarde' => 'sunset', 'Noite' => 'moon'];
    $stepNames = [1 => 'Serviço', 2 => 'Com quem', 3 => 'Horário'];
@endphp
<div class="mt-4" x-data="{ confirmingSlot: null, confirmingCancelId: null }"
     wire:loading.class="opacity-60" wire:target="selectService,selectProfessional,selectDate,book,backTo,confirmIdentity,confirmReturning,cancel">

    {{-- Topo --}}
    <div class="ardesk-fade-up -mt-4 flex items-center justify-between gap-3">
        <a href="{{ route('portal.hub') }}" aria-label="Voltar" class="inline-flex h-10 w-10 items-center justify-center rounded-full transition hover:scale-105" style="{{ $glass }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
        </a>
        @if ($myAppointments->isEmpty())
            <button type="button" wire:click="openViewAppointmentsModal" class="inline-flex h-10 items-center gap-2 rounded-full px-4 text-[13px] font-bold transition hover:scale-[1.02]" style="{{ $glass }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['calendar'] }}" /></svg>
                Meus horários
            </button>
        @endif
    </div>
    <p class="ardesk-fade-up mt-6 text-[11px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }}; animation-delay: 40ms;">Agendamento</p>
    <h1 class="ardesk-fade-up mt-2 text-[32px] font-extrabold leading-[1.05] tracking-tight" style="{{ $display }} animation-delay: 80ms;">Agende seu horário</h1>
    <p class="ardesk-fade-up mt-2 text-[15px] font-medium" style="{{ $soft }} animation-delay: 120ms;">Escolha, confirme e pronto: o horário já fica reservado pra você.</p>

    {{-- Agendado! --}}
    @if ($justBookedLabel)
        <div class="ardesk-fade-up mt-6 overflow-hidden rounded-[28px] p-5" style="background: linear-gradient(135deg, #059669, #047857); color: #fff;">
            <div class="flex items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/20">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </span>
                <div class="min-w-0">
                    <p class="text-[20px] font-extrabold leading-tight" style="{{ $display }}">Agendado!</p>
                    <p class="text-[14px] font-semibold opacity-90">{{ $justBookedLabel }}</p>
                </div>
            </div>
            <p class="mt-3 text-[13px] font-medium opacity-85">Se precisar desmarcar, é só voltar aqui em "Seus horários".</p>
        </div>
    @endif

    {{-- Seus horários --}}
    @if ($myAppointments->isNotEmpty())
        <section class="ardesk-fade-up mt-6" style="animation-delay: 140ms;">
            <p class="mb-2.5 text-[12px] font-extrabold uppercase tracking-[0.14em]" style="{{ $soft }}">Seus horários</p>
            <div class="space-y-2.5">
                @foreach ($myAppointments as $appointment)
                    @php
                        $d = $appointment->starts_at;
                    @endphp
                    <div class="flex items-center gap-3.5 rounded-3xl p-3.5" style="{{ $glass }}" wire:key="mine-{{ $appointment->id }}">
                        <span class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl leading-none" style="{{ $primary }}">
                            <span class="text-[20px] font-extrabold" style="{{ $display }}">{{ $d->format('d') }}</span>
                            <span class="mt-0.5 text-[11px] font-bold uppercase">{{ $months[$d->month - 1] }}</span>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[15.5px] font-extrabold leading-tight">{{ ucfirst($d->locale('pt_BR')->isoFormat('dddd')) }}, {{ $d->format('H:i') }}</p>
                            <p class="mt-0.5 truncate text-[12.5px] font-medium" style="{{ $soft }}">
                                {{ $appointment->service?->name ?? 'Serviço' }}{{ $appointment->professional ? ' · '.$appointment->professional->name : '' }}
                            </p>
                        </div>
                        <button type="button" @click="confirmingCancelId = {{ $appointment->id }}" class="shrink-0 rounded-full px-3 py-1.5 text-[12.5px] font-bold transition hover:bg-red-500/10" style="color: #ef4444;">Desmarcar</button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Passo a passo --}}
    <div class="ardesk-fade-up mt-7 flex items-center gap-1.5" style="animation-delay: 160ms;">
        @foreach ($stepNames as $n => $name)
            @php
                $done = $step > $n;
                $current = $step === $n;
                $label = $done ? ($n === 1 ? $selectedService?->name : ($n === 2 ? $selectedProfessional?->name : $name)) : $name;
            @endphp
            <button type="button" @if ($done) wire:click="backTo({{ $n }})" @else disabled @endif
                    class="flex min-w-0 flex-1 items-center justify-center gap-1 rounded-2xl px-1.5 py-2.5 transition {{ $done ? 'hover:brightness-110' : '' }}"
                    style="{{ $current ? 'background-color: color-mix(in srgb, '.$btn.' 12%, transparent); box-shadow: inset 0 0 0 1.5px '.$btn.';' : $glass }}">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10.5px] font-extrabold"
                      style="{{ $done || $current ? $primary : 'background-color: color-mix(in srgb, '.$fg.' 10%, transparent);' }}">
                    @if ($done)
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3 w-3"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    @else
                        {{ $n }}
                    @endif
                </span>
                <span class="truncate text-[12px] font-extrabold tracking-tight {{ $done || $current ? '' : 'opacity-45' }}">{{ $name }}</span>
            </button>
        @endforeach
    </div>

    @error('slot') <p class="mt-4 rounded-2xl bg-red-500/10 px-4 py-3 text-[13.5px] font-semibold text-red-500">{{ $message }}</p> @enderror

    {{-- 1. Serviço --}}
    @if ($step === 1)
        <div class="mt-5 space-y-2.5">
            @forelse ($services as $service)
                <button type="button" wire:click="selectService({{ $service->id }})" wire:key="svc-{{ $service->id }}"
                        class="ardesk-fade-up group flex w-full items-center gap-3.5 rounded-3xl p-4 text-left transition hover:-translate-y-0.5 active:scale-[0.99]"
                        style="{{ $glass }} animation-delay: {{ 180 + min($loop->index, 8) * 40 }}ms;">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-[18px] font-extrabold"
                          style="{{ $display }} background-color: color-mix(in srgb, {{ $btn }} 13%, transparent); color: {{ $btn }};">
                        {{ mb_strtoupper(mb_substr($service->name, 0, 1)) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[16px] font-extrabold leading-tight">{{ $service->name }}</span>
                        @if ($service->description)
                            <span class="mt-0.5 line-clamp-2 block text-[13px] font-medium leading-snug" style="{{ $soft }}">{{ $service->description }}</span>
                        @endif
                        <span class="mt-2 flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[12px] font-bold" style="background-color: color-mix(in srgb, {{ $fg }} 7%, transparent);">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['clock'] }}" /></svg>
                                {{ $service->duration_minutes }} min
                            </span>
                            @if ($service->price)
                                <span class="rounded-full px-2.5 py-1 text-[12.5px] font-extrabold" style="background-color: color-mix(in srgb, {{ $btn }} 12%, transparent); color: {{ $btn }};">{{ $money($service->price) }}</span>
                            @endif
                        </span>
                    </span>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition group-hover:translate-x-0.5" style="{{ $primary }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </span>
                </button>
            @empty
                <p class="rounded-3xl p-8 text-center text-[14px] font-medium" style="{{ $glass }} {{ $soft }}">Nenhum serviço disponível no momento.</p>
            @endforelse
        </div>
    @endif

    {{-- 2. Profissional --}}
    @if ($step === 2)
        <p class="mt-5 mb-2.5 text-[14px] font-semibold" style="{{ $soft }}">Com quem você quer agendar?</p>
        <div class="grid grid-cols-2 gap-2.5">
            @forelse ($professionals as $professional)
                @php
                    $next = $nextByProfessional[$professional->id] ?? null;
                @endphp
                <button type="button" wire:click="selectProfessional({{ $professional->id }})" wire:key="pro-{{ $professional->id }}"
                        class="ardesk-fade-up group flex flex-col items-center rounded-3xl px-3 pb-4 pt-5 text-center transition hover:-translate-y-0.5 active:scale-[0.98]"
                        style="{{ $glass }} animation-delay: {{ min($loop->index, 8) * 50 }}ms;">
                    @if ($professional->photoUrl())
                        <img src="{{ $professional->photoUrl() }}" alt="" class="h-[4.5rem] w-[4.5rem] rounded-full object-cover" style="box-shadow: 0 0 0 3px {{ $bg }}, 0 0 0 4.5px color-mix(in srgb, {{ $btn }} 40%, transparent);">
                    @else
                        <span class="flex h-[4.5rem] w-[4.5rem] items-center justify-center rounded-full text-[26px] font-extrabold" style="{{ $display }} {{ $primary }}">{{ mb_strtoupper(mb_substr($professional->name, 0, 1)) }}</span>
                    @endif
                    <span class="mt-3 line-clamp-2 text-[15px] font-extrabold leading-tight">{{ $professional->name }}</span>
                    @if ($next)
                        <span class="mt-1.5 inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11.5px] font-bold" style="background-color: color-mix(in srgb, #10b981 14%, transparent); color: #059669;">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            {{ $next->isToday() ? 'Hoje' : ($next->isTomorrow() ? 'Amanhã' : ucfirst($next->locale('pt_BR')->isoFormat('ddd D/MM'))) }}, {{ $next->format('H:i') }}
                        </span>
                    @else
                        <span class="mt-1.5 text-[11.5px] font-semibold" style="{{ $soft }}">Sem horários livres</span>
                    @endif
                </button>
            @empty
                <p class="col-span-2 rounded-3xl p-8 text-center text-[14px] font-medium" style="{{ $glass }} {{ $soft }}">Nenhum profissional disponível no momento.</p>
            @endforelse
        </div>
    @endif

    {{-- 3. Horário --}}
    @if ($step === 3)
        {{-- Resumo do que foi escolhido --}}
        <div class="mt-5 flex items-center gap-3 rounded-3xl p-3.5" style="{{ $glass }}">
            @if ($selectedProfessional?->photoUrl())
                <img src="{{ $selectedProfessional->photoUrl() }}" alt="" class="h-12 w-12 shrink-0 rounded-full object-cover">
            @else
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-[18px] font-extrabold" style="{{ $display }} {{ $primary }}">{{ mb_strtoupper(mb_substr((string) $selectedProfessional?->name, 0, 1)) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="truncate text-[15px] font-extrabold leading-tight">{{ $selectedService?->name }}</p>
                <p class="truncate text-[12.5px] font-medium" style="{{ $soft }}">
                    com {{ $selectedProfessional?->name }} · {{ $selectedService?->duration_minutes }} min{{ $selectedService?->price ? ' · '.$money($selectedService->price) : '' }}
                </p>
            </div>
            <button type="button" wire:click="backTo(1)" class="shrink-0 text-[12.5px] font-bold" style="color: {{ $btn }};">Trocar</button>
        </div>

        @if (empty($slotsByDate))
            <div class="mt-4 rounded-3xl p-8 text-center" style="{{ $glass }}">
                <p class="text-[15px] font-bold">Sem horários livres nos próximos dias.</p>
                <button type="button" wire:click="backTo(2)" class="mt-2 text-[13px] font-bold" style="color: {{ $btn }};">Escolher outro profissional</button>
            </div>
        @else
            {{-- Dias --}}
            @php
                $selectedCarbon = $selectedDate ? \Illuminate\Support\Carbon::parse($selectedDate) : null;
            @endphp
            <div class="mt-5 flex items-end justify-between">
                <p class="text-[12px] font-extrabold uppercase tracking-[0.14em]" style="{{ $soft }}">Escolha o dia</p>
                @if ($selectedCarbon)
                    <p class="text-[13px] font-bold">{{ ucfirst($selectedCarbon->locale('pt_BR')->isoFormat('MMMM [de] YYYY')) }}</p>
                @endif
            </div>
            <div class="relative mt-2.5" x-data="{ atEnd: false, check() { const s = $refs.days; this.atEnd = s.scrollLeft + s.clientWidth >= s.scrollWidth - 4; } }" x-init="check()">
                <div x-ref="days" @scroll="check()" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" style="scrollbar-width: none;">
                    @foreach ($slotsByDate as $date => $daySlots)
                        @php
                            $c = \Illuminate\Support\Carbon::parse($date);
                            $isSel = $date === $selectedDate;
                        @endphp
                        <button type="button" wire:click="selectDate('{{ $date }}')" wire:key="date-{{ $date }}"
                                class="flex w-[4.25rem] shrink-0 flex-col items-center rounded-2xl py-3 transition active:scale-95"
                                style="{{ $isSel ? $primary.' box-shadow: 0 10px 24px -12px '.$btn.';' : $glass }}">
                            <span class="text-[11px] font-bold uppercase tracking-wide {{ $isSel ? '' : 'opacity-60' }}">{{ $c->isToday() ? 'Hoje' : ($c->isTomorrow() ? 'Amanhã' : $c->locale('pt_BR')->isoFormat('ddd')) }}</span>
                            <span class="mt-0.5 text-[22px] font-extrabold leading-none" style="{{ $display }}">{{ $c->format('d') }}</span>
                            <span class="mt-1 text-[10.5px] font-bold {{ $isSel ? 'opacity-80' : 'opacity-50' }}">{{ count($daySlots) }} {{ count($daySlots) === 1 ? 'vaga' : 'vagas' }}</span>
                        </button>
                    @endforeach
                </div>
                <div x-show="! atEnd" class="pointer-events-none absolute bottom-1 right-0 top-0 w-10" style="background: linear-gradient(to right, transparent, {{ $bg }});"></div>
            </div>

            {{-- Horários do dia, por período --}}
            @if (! empty($periodsForSelectedDate))
                <div class="mt-6 space-y-5">
                    @foreach ($periodsForSelectedDate as $periodLabel => $periodSlots)
                        @if (count($periodSlots))
                            <div wire:key="period-{{ $periodLabel }}">
                                <p class="mb-2.5 flex items-center gap-1.5 text-[13px] font-extrabold">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4" style="color: {{ $btn }};"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$periodIcon[$periodLabel] ?? 'clock'] }}" /></svg>
                                    {{ $periodLabel }}
                                    <span class="font-semibold" style="{{ $soft }}">· {{ count($periodSlots) }}</span>
                                </p>
                                <div class="grid grid-cols-4 gap-2">
                                    @foreach ($periodSlots as $slot)
                                        @php
                                            $sa = $slot['starts_at'];
                                            $long = ucfirst($sa->locale('pt_BR')->isoFormat('dddd, D [de] MMMM')).' às '.$sa->format('H:i');
                                        @endphp
                                        <button type="button" wire:key="slot-{{ $sa->format('YmdHi') }}"
                                                @click="confirmingSlot = { value: @js($sa->toDateTimeString()), label: @js($long) }"
                                                class="h-11 rounded-2xl text-[15px] font-extrabold tabular-nums transition hover:-translate-y-0.5 hover:brightness-110 active:scale-95"
                                                style="{{ $glass }}">
                                            {{ $sa->format('H:i') }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        @endif
    @endif

    {{-- Confirmar horário --}}
    <div x-show="confirmingSlot" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6" style="background-color: rgba(0,0,0,0.6);"
         @click.self="confirmingSlot = null" x-transition.opacity>
        <div class="w-full max-w-md rounded-t-[30px] p-6 sm:rounded-[30px]" style="{{ $sheet }} padding-bottom: max(1.5rem, env(safe-area-inset-bottom));" x-show="confirmingSlot" x-transition>
            <p class="text-[11px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">Confirme seu horário</p>
            <p class="mt-1.5 text-[24px] font-extrabold leading-tight" style="{{ $display }}" x-text="confirmingSlot?.label"></p>
            <div class="mt-4 space-y-2.5 rounded-3xl p-4" style="{{ $glass }}">
                <div class="flex items-center justify-between gap-3 text-[14px]"><span style="{{ $soft }}">Serviço</span><span class="text-right font-bold">{{ $selectedService?->name }}</span></div>
                <div class="flex items-center justify-between gap-3 text-[14px]"><span style="{{ $soft }}">Profissional</span><span class="text-right font-bold">{{ $selectedProfessional?->name }}</span></div>
                <div class="flex items-center justify-between gap-3 text-[14px]"><span style="{{ $soft }}">Duração</span><span class="font-bold">{{ $selectedService?->duration_minutes }} min</span></div>
                @if ($selectedService?->price)
                    <div class="flex items-center justify-between gap-3 text-[14px]"><span style="{{ $soft }}">Valor</span><span class="font-extrabold">{{ $money($selectedService->price) }}</span></div>
                @endif
            </div>
            <button type="button" @click="$wire.book(confirmingSlot.value); confirmingSlot = null" class="ardesk-shine mt-5 flex h-[3.25rem] w-full items-center justify-center rounded-2xl text-[16px] font-extrabold transition hover:brightness-110 active:scale-[0.985]" style="{{ $primary }}">Confirmar horário</button>
            <button type="button" @click="confirmingSlot = null" class="mt-2 h-11 w-full rounded-2xl text-[14px] font-bold" style="{{ $soft }}">Escolher outro</button>
        </div>
    </div>

    {{-- Desmarcar --}}
    <div x-show="confirmingCancelId" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6" style="background-color: rgba(0,0,0,0.6);"
         @click.self="confirmingCancelId = null" x-transition.opacity>
        <div class="w-full max-w-md rounded-t-[30px] p-6 text-center sm:rounded-[30px]" style="{{ $sheet }} padding-bottom: max(1.5rem, env(safe-area-inset-bottom));">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-red-500/12 text-red-500" style="background-color: rgba(239,68,68,.12);">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
            </span>
            <p class="mt-4 text-[22px] font-extrabold" style="{{ $display }}">Desmarcar esse horário?</p>
            <p class="mt-1 text-[14px] font-medium" style="{{ $soft }}">A vaga fica livre pra outra pessoa.</p>
            <button type="button" @click="$wire.cancel(confirmingCancelId); confirmingCancelId = null" class="mt-5 h-[3.25rem] w-full rounded-2xl bg-red-500 text-[15px] font-extrabold text-white transition hover:bg-red-600">Sim, desmarcar</button>
            <button type="button" @click="confirmingCancelId = null" class="mt-2 h-11 w-full rounded-2xl text-[14px] font-bold" style="{{ $soft }}">Manter horário</button>
        </div>
    </div>

    {{-- Ver meus horários (sem login) --}}
    @if ($showViewAppointmentsModal)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6" style="background-color: rgba(0,0,0,0.6);" wire:click.self="closeViewAppointmentsModal">
            <div class="w-full max-w-md rounded-t-[30px] p-6 sm:rounded-[30px]" style="{{ $sheet }} padding-bottom: max(1.5rem, env(safe-area-inset-bottom));">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[22px] font-extrabold leading-tight" style="{{ $display }}">Seus horários</p>
                        <p class="mt-1 text-[14px] font-medium" style="{{ $soft }}">Digite o CPF que você usou pra agendar.</p>
                    </div>
                    <button type="button" wire:click="closeViewAppointmentsModal" aria-label="Fechar" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" style="{{ $glass }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <form wire:submit="viewMyAppointments" class="mt-5 space-y-3">
                    <div>
                        <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="viewAppointmentsCpf" placeholder="000.000.000-00" autofocus class="{{ $fieldClass }} tracking-wide" style="{{ $field }}">
                        @error('viewAppointmentsCpf') <p class="mt-1.5 text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="ardesk-shine flex h-[3.25rem] w-full items-center justify-center rounded-2xl text-[16px] font-extrabold transition hover:brightness-110" style="{{ $primary }}">Ver meus horários</button>
                </form>
            </div>
        </div>
    @endif

    {{-- Identificação rápida (quem ainda não entrou) --}}
    @if ($pendingStartsAt)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6" style="background-color: rgba(0,0,0,0.6);" wire:click.self="closeIdentifyModal">
            <div class="max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[30px] p-6 sm:rounded-[30px]" style="{{ $sheet }} padding-bottom: max(1.5rem, env(safe-area-inset-bottom));">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">Quase lá</p>
                        <p class="mt-1 text-[22px] font-extrabold leading-tight" style="{{ $display }}">Só falta dizer quem é você</p>
                    </div>
                    <button type="button" wire:click="closeIdentifyModal" aria-label="Fechar" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" style="{{ $glass }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <div class="mt-4 flex items-center gap-3 rounded-2xl p-3" style="{{ $glass }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" style="{{ $primary }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['calendar'] }}" /></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-[14px] font-extrabold">{{ $selectedService?->name }} com {{ $selectedProfessional?->name }}</p>
                        <p class="text-[12.5px] font-semibold" style="{{ $soft }}">{{ $pendingSlotLabel }}</p>
                    </div>
                </div>

                <div class="mt-4 flex rounded-2xl p-1" style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent);">
                    <button type="button" wire:click="setIdentifyMode('returning')" class="flex-1 rounded-xl py-2.5 text-[13.5px] font-bold transition" style="{{ $identifyMode === 'returning' ? $primary : 'opacity: .6;' }}">Já sou cliente</button>
                    <button type="button" wire:click="setIdentifyMode('new')" class="flex-1 rounded-xl py-2.5 text-[13.5px] font-bold transition" style="{{ $identifyMode === 'new' ? $primary : 'opacity: .6;' }}">Primeira vez</button>
                </div>

                @error('slot') <p class="mt-3 text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror

                @if ($identifyMode === 'returning')
                    <form wire:submit="confirmReturning" class="mt-4 space-y-3">
                        <div>
                            <label class="mb-1.5 block text-[13px] font-bold" style="{{ $soft }}">Seu CPF</label>
                            <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="returningCpf" placeholder="000.000.000-00" autofocus class="{{ $fieldClass }} tracking-wide" style="{{ $field }}">
                            @error('returningCpf') <p class="mt-1.5 text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" wire:loading.attr="disabled" wire:target="confirmReturning" class="ardesk-shine flex h-[3.25rem] w-full items-center justify-center rounded-2xl text-[16px] font-extrabold transition hover:brightness-110 disabled:opacity-60" style="{{ $primary }}">Confirmar agendamento</button>
                    </form>
                @else
                    <form wire:submit="confirmIdentity" class="mt-4 space-y-3">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <input type="text" wire:model="identifyName" placeholder="Nome" autocomplete="given-name" autofocus class="{{ $fieldClass }}" style="{{ $field }}">
                                @error('identifyName') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="text" wire:model="identifyLastName" placeholder="Sobrenome" autocomplete="family-name" class="{{ $fieldClass }}" style="{{ $field }}">
                                @error('identifyLastName') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <input type="text" inputmode="numeric" x-mask="(99) 99999-9999" wire:model="identifyPhone" placeholder="WhatsApp" autocomplete="tel" class="{{ $fieldClass }}" style="{{ $field }}">
                            @error('identifyPhone') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="identifyCpf" placeholder="CPF" class="{{ $fieldClass }}" style="{{ $field }}">
                            @error('identifyCpf') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" wire:loading.attr="disabled" wire:target="confirmIdentity" class="ardesk-shine flex h-[3.25rem] w-full items-center justify-center rounded-2xl text-[16px] font-extrabold transition hover:brightness-110 disabled:opacity-60" style="{{ $primary }}">Confirmar agendamento</button>
                        <p class="text-center text-[12px] font-medium" style="{{ $soft }}">Seus dados ficam só com a loja, protegidos pela LGPD.</p>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
