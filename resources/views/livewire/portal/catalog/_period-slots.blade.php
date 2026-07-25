@if (! empty($periodsForSelectedDate))
    <div class="space-y-4 mb-6">
        @foreach ($periodsForSelectedDate as $periodLabel => $periodSlots)
            <div wire:key="period-{{ $periodLabel }}">
                <h3 class="text-[11px] font-semibold uppercase tracking-wide opacity-45 mb-2">{{ $periodLabel }}</h3>
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                    @foreach ($periodSlots as $slot)
                        @php($slotValue = $slot['starts_at']->toDateTimeString())
                        <button type="button" wire:click="selectSlot('{{ $slotValue }}')" wire:key="slot-{{ $slot['starts_at']->format('Hi') }}"
                                class="rounded-xl px-3 py-2.5 text-sm font-medium transition hover:brightness-110 active:scale-[0.97]"
                                style="{{ $selectedSlotStartsAt === $slotValue
                                    ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';'
                                    : 'box-shadow: inset 0 0 0 1px color-mix(in srgb, '.$theme['foreground'].' 15%, transparent);' }}">
                            {{ $slot['starts_at']->format('H:i') }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif
