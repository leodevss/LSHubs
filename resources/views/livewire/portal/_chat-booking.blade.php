{{-- Cartão de agendamento dentro da conversa com o Léo. $index = posição da mensagem; $state = escolhas. --}}
@php
    $bv = $this->bookingView($state);
    $fgB = $theme['foreground'];
    $btnB = $theme['button'];
    $pill = "background-color: color-mix(in srgb, {$fgB} 7%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fgB} 12%, transparent);";
    $on = "background-color: {$btnB}; color: {$theme['text']};";
    $softB = "color: color-mix(in srgb, {$fgB} 62%, transparent);";
    $inputB = "background-color: color-mix(in srgb, {$fgB} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fgB} 16%, transparent); color: {$fgB}; --tw-ring-color: {$btnB};";
    $verified = $this->verifiedCustomer();
    $slot = $state['slot'] ? \Carbon\Carbon::parse($state['slot']) : null;
@endphp
{{-- Toque dá retorno na hora: o botão "afunda" e o cartão esmaece de leve até a próxima etapa chegar. --}}
<div class="w-full max-w-[94%] overflow-hidden rounded-2xl transition-opacity [&_button]:transition [&_button:active]:scale-[0.97]" style="{{ $bubble }} {{ $ring }}"
     wire:loading.class="opacity-60 pointer-events-none" wire:target="bookingSet,bookingConfirm">
    @if (! empty($state['done']))
        <div class="flex items-center gap-3 p-3.5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[14px] font-extrabold">Agendado!</p>
                <p class="truncate text-[12.5px]" style="{{ $softB }}">{{ $bv['service']?->name }} · {{ $state['done'] }}</p>
            </div>
        </div>
    @else
        {{-- O que já foi escolhido (toque pra trocar) --}}
        @if ($bv['service'])
            <div class="flex flex-wrap gap-1.5 border-b px-3 pb-2.5 pt-3" style="border-color: color-mix(in srgb, {{ $fgB }} 10%, transparent);">
                <button type="button" wire:click="bookingSet({{ $index }}, 'service')" class="rounded-full px-2.5 py-1 text-[11.5px] font-bold" style="{{ $pill }}">{{ $bv['service']->name }} ✕</button>
                @if ($bv['professional'])
                    <button type="button" wire:click="bookingSet({{ $index }}, 'professional')" class="rounded-full px-2.5 py-1 text-[11.5px] font-bold" style="{{ $pill }}">{{ $bv['professional']->name }} ✕</button>
                @endif
                @if ($slot)
                    <button type="button" wire:click="bookingSet({{ $index }}, 'slot')" class="rounded-full px-2.5 py-1 text-[11.5px] font-bold" style="{{ $on }}">{{ ucfirst($slot->locale('pt_BR')->isoFormat('ddd D/MM')) }} · {{ $slot->format('H:i') }} ✕</button>
                @endif
            </div>
        @endif

        <div class="space-y-2.5 p-3">
            @error('booking') <p class="rounded-xl bg-red-500/10 px-3 py-2 text-[12.5px] font-semibold text-red-500">{{ $message }}</p> @enderror
            @if (! $bv['service'])
                <p class="text-[12.5px] font-bold" style="{{ $softB }}">Qual serviço?</p>
                @foreach ($bv['services'] as $svc)
                    <button type="button" wire:click="bookingSet({{ $index }}, 'service', '{{ $svc->id }}')" class="flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-left transition hover:brightness-110" style="{{ $pill }}">
                        <span class="min-w-0">
                            <span class="block truncate text-[13.5px] font-bold">{{ $svc->name }}</span>
                            <span class="block text-[11.5px]" style="{{ $softB }}">{{ $svc->duration_minutes }} min{{ $svc->price ? ' · R$ '.number_format((float) $svc->price, 2, ',', '.') : '' }}</span>
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4 shrink-0 opacity-50"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </button>
                @endforeach
            @elseif (! $bv['professional'])
                <p class="text-[12.5px] font-bold" style="{{ $softB }}">Com quem?</p>
                @foreach ($bv['professionals'] as $p)
                    <button type="button" wire:click="bookingSet({{ $index }}, 'professional', '{{ $p['model']->id }}')" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition hover:brightness-110" style="{{ $pill }}">
                        @if ($p['model']->photoUrl())
                            <img src="{{ $p['model']->photoUrl() }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                        @else
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[13px] font-extrabold" style="{{ $on }}">{{ mb_strtoupper(mb_substr($p['model']->name, 0, 1)) }}</span>
                        @endif
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[13.5px] font-bold">{{ $p['model']->name }}</span>
                            <span class="block text-[11.5px] {{ $p['next'] ? 'text-emerald-600' : '' }}" @unless ($p['next']) style="{{ $softB }}" @endunless>
                                {{ $p['next'] ? 'Livre '.($p['next']->isToday() ? 'hoje' : ($p['next']->isTomorrow() ? 'amanhã' : $p['next']->locale('pt_BR')->isoFormat('ddd D/MM'))).' às '.$p['next']->format('H:i') : 'Sem horários livres' }}
                            </span>
                        </span>
                    </button>
                @endforeach
            @elseif (! $slot)
                @if (empty($bv['days']))
                    <p class="text-[13px]" style="{{ $softB }}">Sem horários livres nos próximos dias. <button type="button" wire:click="bookingSet({{ $index }}, 'professional')" class="font-bold underline">Escolher outra pessoa</button></p>
                @else
                    <p class="text-[12.5px] font-bold" style="{{ $softB }}">Qual dia?</p>
                    <div class="-mx-3 flex gap-1.5 overflow-x-auto px-3 pb-0.5" style="scrollbar-width: none;">
                        @foreach ($bv['days'] as $d)
                            @php($dc = \Carbon\Carbon::parse($d))
                            <button type="button" wire:click="bookingSet({{ $index }}, 'date', '{{ $d }}')" class="flex w-14 shrink-0 flex-col items-center rounded-xl py-2 transition" style="{{ $d === $bv['date'] ? $on : $pill }}">
                                <span class="text-[10px] font-bold uppercase">{{ $dc->isToday() ? 'Hoje' : ($dc->isTomorrow() ? 'Amanhã' : $dc->locale('pt_BR')->isoFormat('ddd')) }}</span>
                                <span class="text-[17px] font-extrabold leading-tight">{{ $dc->format('d') }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p class="pt-1 text-[12.5px] font-bold" style="{{ $softB }}">Qual horário?</p>
                    <div class="grid grid-cols-4 gap-1.5">
                        @foreach ($bv['times'] as $t)
                            <button type="button" wire:click="bookingSet({{ $index }}, 'slot', '{{ $t->toDateTimeString() }}')" class="h-9 rounded-xl text-[13px] font-extrabold tabular-nums transition hover:brightness-110" style="{{ $pill }}">{{ $t->format('H:i') }}</button>
                        @endforeach
                    </div>
                @endif
            @else
                {{-- Resumo + quem é --}}
                <div class="rounded-xl p-3" style="{{ $pill }}">
                    <p class="text-[15px] font-extrabold leading-tight">{{ ucfirst($slot->locale('pt_BR')->isoFormat('dddd, D [de] MMMM')) }} às {{ $slot->format('H:i') }}</p>
                    <p class="mt-0.5 text-[12px]" style="{{ $softB }}">{{ $bv['service']->name }} com {{ $bv['professional']->name }} · {{ $bv['service']->duration_minutes }} min{{ $bv['service']->price ? ' · R$ '.number_format((float) $bv['service']->price, 2, ',', '.') : '' }}</p>
                </div>

                @if ($verified)
                    <p class="text-[12.5px]" style="{{ $softB }}">Vou marcar no nome de <b style="color: {{ $fgB }}">{{ strtok(trim($verified->name), ' ') }}</b>.</p>
                @else
                    <p class="text-[12.5px] font-bold" style="{{ $softB }}">Pra confirmar, me diz quem é você:</p>
                    <div class="space-y-2">
                        <input type="text" wire:model="bookingName" placeholder="Nome completo" autocomplete="name" class="h-11 w-full rounded-xl px-3.5 text-[16px] placeholder:opacity-45 focus:outline-none focus:ring-2" style="{{ $inputB }}">
                        @error('bookingName') <p class="text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <input type="text" inputmode="numeric" x-mask="(99) 99999-9999" wire:model="bookingPhone" placeholder="WhatsApp" autocomplete="tel" class="h-11 w-full rounded-xl px-3.5 text-[16px] placeholder:opacity-45 focus:outline-none focus:ring-2" style="{{ $inputB }}">
                                @error('bookingPhone') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="bookingCpf" placeholder="CPF" class="h-11 w-full rounded-xl px-3.5 text-[16px] placeholder:opacity-45 focus:outline-none focus:ring-2" style="{{ $inputB }}">
                                @error('bookingCpf') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p class="text-[11px]" style="{{ $softB }}">Seus dados vão direto pra loja, protegidos pela LGPD.</p>
                    </div>
                @endif

                <button type="button" wire:click="bookingConfirm({{ $index }})" wire:loading.attr="disabled" wire:target="bookingConfirm"
                        class="flex h-11 w-full items-center justify-center rounded-xl text-[14px] font-extrabold transition hover:brightness-110 disabled:opacity-60" style="{{ $on }}">
                    <span wire:loading.remove wire:target="bookingConfirm">Confirmar horário</span>
                    <span wire:loading wire:target="bookingConfirm">Agendando...</span>
                </button>
            @endif
        </div>
    @endif
</div>
