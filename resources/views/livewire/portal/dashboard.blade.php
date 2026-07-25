<div class="mt-4">
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');
        $firstName = explode(' ', trim($customer->name))[0];
    @endphp
    <div class="ardesk-fade-up flex items-center gap-3 mb-6">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-base font-semibold"
             style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
            {{ mb_substr($firstName, 0, 1) }}
        </div>
        <div>
            <div class="text-xs opacity-60">{{ $greeting }}</div>
            <div class="text-base font-semibold">{{ $firstName }}</div>
        </div>
    </div>

    @if ($nextAppointment)
        <a href="{{ route('portal.scheduling.index') }}"
           style="animation-delay: 40ms; background-color: color-mix(in srgb, {{ $theme['button'] }} 12%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['button'] }} 30%, transparent);"
           class="ardesk-fade-up group flex items-center gap-3 rounded-2xl p-4 mb-6 transition active:scale-[0.98]">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                  style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0V11.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5" />
                </svg>
            </span>
            <div class="flex-1 min-w-0">
                <div class="text-xs font-medium opacity-70 uppercase tracking-wide">Próximo agendamento</div>
                <div class="text-sm font-semibold mt-0.5">
                    {{ $nextAppointment->starts_at->translatedFormat('d \d\e M') }} às {{ $nextAppointment->starts_at->format('H:i') }}
                </div>
                <div class="text-xs opacity-70 mt-0.5">
                    {{ $nextAppointment->service?->name ?? 'Serviço' }}
                    @if ($nextAppointment->professional)
                        &middot; {{ $nextAppointment->professional->name }}
                    @endif
                </div>
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                 class="h-4 w-4 opacity-60 transition group-hover:translate-x-1 shrink-0">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
        </a>
    @endif

    @if ($services !== null && $services->isNotEmpty())
        <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5">Nossos serviços</h2>

        <div class="space-y-2 mb-6">
            @foreach ($services as $index => $service)
                @php $delay = $index * 60; @endphp
                <a href="{{ route('portal.scheduling.index', ['service' => $service->id]) }}"
                   style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                   class="ardesk-fade-up ardesk-card ardesk-shine group flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
                    <span class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                          style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                        <span class="text-[13px] font-bold leading-none">{{ $service->duration_minutes }}</span>
                        <span class="text-[8px] uppercase tracking-wide leading-none mt-0.5 opacity-80">min</span>
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-semibold truncate">{{ $service->name }}</div>
                        @if ($service->price)
                            <div class="text-xs opacity-70 mt-0.5">R$ {{ number_format($service->price, 2, ',', '.') }}</div>
                        @endif
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                         class="h-4 w-4 opacity-60 transition group-hover:translate-x-1 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @endforeach
        </div>
    @endif

    @if ($openInvoices !== null)
        <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5">Cobranças em aberto</h2>

        <div class="space-y-2">
            @forelse ($openInvoices as $invoice)
                <a href="{{ route('portal.invoices.show', $invoice) }}" class="flex items-center justify-between rounded-lg px-4 py-3"
                   style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                    <div>
                        <div class="text-sm">R$ {{ number_format($invoice->amount, 2, ',', '.') }}</div>
                        <div class="text-xs opacity-60">Vence em {{ $invoice->due_date->format('d/m/Y') }}</div>
                    </div>
                    <span @class([
                        'text-xs' => true,
                        'text-amber-400' => $invoice->status === 'pendente',
                        'text-red-400' => $invoice->status === 'atrasado',
                    ])>{{ ucfirst($invoice->status) }}</span>
                </a>
            @empty
                <p class="text-sm opacity-50">Nenhuma cobrança em aberto.</p>
            @endforelse
        </div>
    @endif

    @if ($openOrders !== null && $openOrders->isNotEmpty())
        <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5 mt-6">Pedidos em aberto</h2>

        <div class="space-y-2">
            @foreach ($openOrders as $index => $order)
                @php
                    $orderPaymentStatus = $order->invoice?->status ?? 'pendente';
                    $delay = $index * 60;
                @endphp
                <a href="{{ route('portal.orders.show', $order) }}"
                   style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                   class="ardesk-fade-up ardesk-card ardesk-shine group flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                          style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.836l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.994-4.693 2.602-7.153.083-.335-.17-.66-.516-.66H5.106M7.5 14.25 5.106 5.106M9.75 18.75a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm9 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                        </svg>
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-semibold">R$ {{ number_format($order->total_amount, 2, ',', '.') }}</div>
                        <div class="text-xs opacity-70 mt-0.5">{{ $order->created_at->translatedFormat('d \d\e M') }}</div>
                    </div>
                    <span @class([
                        'text-xs shrink-0' => true,
                        'text-emerald-400' => $orderPaymentStatus === 'pago',
                        'text-amber-400' => $orderPaymentStatus === 'pendente',
                        'text-red-400' => $orderPaymentStatus === 'atrasado',
                    ])>{{ ucfirst($orderPaymentStatus) }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                         class="h-4 w-4 opacity-60 transition group-hover:translate-x-1 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @endforeach
        </div>
    @endif

    @if ($whatsappUrl)
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
           style="--ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
           class="ardesk-card ardesk-shine group mt-6 flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                  style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5">
                    <path d="M3.75 3.5a.75.75 0 0 1 1.014-.7l16.5 6.5a.75.75 0 0 1 0 1.4l-16.5 6.5a.75.75 0 0 1-1.014-.7v-4.882l9.582-1.618-9.582-1.618V3.5Z" />
                </svg>
            </span>
            <div class="flex-1">
                <div class="text-sm font-semibold">Falar no WhatsApp</div>
                <div class="text-xs opacity-70">Precisa de ajuda? Fale com a gente</div>
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                 class="h-4 w-4 opacity-60 transition group-hover:translate-x-1">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
        </a>
    @endif
</div>
