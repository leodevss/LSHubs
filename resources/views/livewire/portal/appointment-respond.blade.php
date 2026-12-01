@php
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 10%, transparent);";
    $soft = "color: color-mix(in srgb, {$fg} 62%, transparent);";
    $primary = "background-color: {$btn}; color: {$theme['text']};";
    $a = $appointment;
    $past = $a->starts_at->isPast();
    $cancelled = $a->status !== 'confirmed';
    $confirmed = (bool) $a->customer_confirmed_at;
@endphp
<div class="mt-2">
    <p class="ardesk-fade-up text-[11px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">Seu horário</p>
    <h1 class="ardesk-fade-up mt-2 text-[30px] font-extrabold leading-[1.1] tracking-tight" style="{{ $display }}">
        @if ($cancelled) Horário desmarcado
        @elseif ($past) Esse horário já passou
        @elseif ($confirmed) Presença confirmada!
        @else Te esperamos {{ $a->starts_at->isTomorrow() ? 'amanhã' : 'no dia' }}!
        @endif
    </h1>

    {{-- O horário --}}
    <div class="ardesk-fade-up mt-5 overflow-hidden rounded-[28px]" style="{{ $glass }} animation-delay: 60ms;">
        <div class="flex items-center gap-4 p-5">
            <span class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-2xl leading-none" style="{{ $cancelled ? 'background-color: color-mix(in srgb, '.$fg.' 10%, transparent);' : $primary }}">
                <span class="text-[24px] font-extrabold" style="{{ $display }}">{{ $a->starts_at->format('d') }}</span>
                <span class="mt-0.5 text-[11px] font-bold uppercase">{{ $a->starts_at->locale('pt_BR')->isoFormat('MMM') }}</span>
            </span>
            <div class="min-w-0">
                <p class="text-[18px] font-extrabold leading-tight {{ $cancelled ? 'line-through opacity-60' : '' }}">{{ ucfirst($a->starts_at->locale('pt_BR')->isoFormat('dddd')) }}, às {{ $a->starts_at->format('H:i') }}</p>
                <p class="mt-0.5 text-[14px] font-medium" style="{{ $soft }}">{{ $a->service?->name ?? 'Atendimento' }}{{ $a->professional ? ' com '.$a->professional->name : '' }}</p>
                <p class="text-[13px] font-medium" style="{{ $soft }}">{{ $tenant->name }}</p>
            </div>
        </div>
        @if ($confirmed && ! $cancelled)
            <div class="flex items-center gap-2 px-5 py-3 text-[13.5px] font-bold text-emerald-700" style="background-color: color-mix(in srgb, #10b981 12%, transparent);">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                Você confirmou. A gente já sabe que você vem.
            </div>
        @endif
    </div>

    @if (! $cancelled && ! $past)
        @if ($askingCancel)
            <div class="ardesk-fade-up mt-5 rounded-3xl p-5" style="{{ $glass }}">
                <p class="text-[16px] font-extrabold">Desmarcar e escolher outro horário?</p>
                <p class="mt-1 text-[14px] font-medium" style="{{ $soft }}">A vaga fica livre pra outra pessoa e você já escolhe um novo horário em seguida.</p>
                <button type="button" wire:click="cancelAndReschedule" wire:loading.attr="disabled" class="mt-4 flex h-12 w-full items-center justify-center rounded-2xl bg-red-500 text-[15px] font-extrabold text-white transition hover:bg-red-600 disabled:opacity-60">Sim, desmarcar e escolher outro</button>
                <button type="button" wire:click="$set('askingCancel', false)" class="mt-2 h-11 w-full rounded-2xl text-[14px] font-bold" style="{{ $soft }}">Manter meu horário</button>
            </div>
        @else
            <div class="ardesk-fade-up mt-5 space-y-2.5" style="animation-delay: 120ms;">
                @unless ($confirmed)
                    <button type="button" wire:click="confirm" wire:loading.attr="disabled" class="ardesk-shine flex h-[3.25rem] w-full items-center justify-center gap-2 rounded-2xl text-[16px] font-extrabold transition hover:brightness-110 disabled:opacity-60" style="{{ $primary }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        Confirmo, estarei lá
                    </button>
                @endunless
                <button type="button" wire:click="$set('askingCancel', true)" class="flex h-12 w-full items-center justify-center rounded-2xl text-[15px] font-bold transition hover:brightness-105" style="{{ $glass }}">Preciso remarcar</button>
            </div>
        @endif
    @elseif ($cancelled)
        <a href="{{ route('portal.scheduling.index') }}" class="ardesk-shine mt-5 flex h-[3.25rem] w-full items-center justify-center rounded-2xl text-[16px] font-extrabold" style="{{ $primary }}">Marcar outro horário</a>
    @endif

    @if ($tenant->whatsapp_sender_number)
        <a href="https://wa.me/{{ preg_replace('/\D/', '', $tenant->whatsapp_sender_number) }}" target="_blank" rel="noopener" class="mt-4 block text-center text-[13.5px] font-bold" style="{{ $soft }}">Dúvida? Fale com a gente no WhatsApp</a>
    @endif
</div>
