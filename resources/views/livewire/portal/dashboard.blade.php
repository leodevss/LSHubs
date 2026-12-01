@php
    // now() está em UTC -- o "Bom dia" usa a hora do Brasil.
    $hour = now()->setTimezone('America/Sao_Paulo')->hour;
    $greeting = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');
    $firstName = explode(' ', trim($customer->name))[0];
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 10%, transparent);";
    $soft = "color: color-mix(in srgb, {$fg} 62%, transparent);";
    $primary = "background-color: {$btn}; color: {$theme['text']};";
    $today = now()->startOfDay();
    $nearest = $invoiceSummary['nearest'] ?? null;
    $late = $nearest && ($nearest->status === 'atrasado' || $nearest->due_date->lt($today));
    $daysToDue = $nearest ? $today->diffInDays($nearest->due_date->copy()->startOfDay(), false) : null;

    $tiles = array_values(array_filter([
        $invoiceSummary !== null ? ['url' => route('portal.invoices.index'), 'label' => 'Cobranças', 'sub' => $invoiceSummary['count'] ? $invoiceSummary['count'].' em aberto' : 'Tudo em dia', 'alert' => $late,
            'icon' => 'M3 7.5 5.25 6l2.25 1.5L9.75 6 12 7.5 14.25 6l2.25 1.5L18.75 6 21 7.5v11.25L18.75 18l-2.25 1.5-2.25-1.5-2.25 1.5-2.25-1.5-2.25 1.5L5.25 18 3 18.75V7.5ZM8.25 10.5h7.5m-7.5 3h4.5'] : null,
        $contractSummary !== null ? ['url' => route('portal.contract'), 'label' => 'Contrato', 'sub' => $contractSummary['days'] >= 0 ? 'Faltam '.$contractSummary['days'].' dias' : 'Encerrado', 'alert' => false,
            'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z'] : null,
        $tenant->hasModule('service_orders') ? ['url' => route('portal.service-orders.index'), 'label' => 'Serviços', 'sub' => $serviceOrderSummary ? $serviceOrderSummary['count'].' em andamento' : 'Histórico', 'alert' => false,
            'icon' => 'M21.75 6.75a4.5 4.5 0 0 1-4.884 4.484c-1.076-.091-2.264.071-2.95.904l-7.152 8.684a2.548 2.548 0 1 1-3.586-3.586l8.684-7.152c.833-.686.995-1.874.904-2.95a4.5 4.5 0 0 1 6.336-4.486l-3.276 3.276a3.004 3.004 0 0 0 2.25 2.25l3.276-3.276c.256.565.398 1.192.398 1.852Z'] : null,
        $orderSummary !== null ? ['url' => route('portal.orders.index'), 'label' => 'Pedidos', 'sub' => $orderSummary['count'] ? $orderSummary['count'].' em andamento' : 'Nenhum em aberto', 'alert' => false,
            'icon' => 'M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z'] : null,
        $tenant->hasModule('scheduling') ? ['url' => route('portal.scheduling.index'), 'label' => 'Agendar', 'sub' => 'Marcar horário', 'alert' => false,
            'icon' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'] : null,
        ['url' => route('portal.profile.edit'), 'label' => 'Minha conta', 'sub' => 'Dados e endereço', 'alert' => false,
            'icon' => 'M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z'],
    ]));
@endphp
<div class="mt-2">
    {{-- Saudação --}}
    <div class="ardesk-fade-up flex items-center gap-3.5">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-[20px] font-extrabold" style="{{ $display }} {{ $primary }}">
            {{ mb_strtoupper(mb_substr($firstName, 0, 1)) }}
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-[24px] font-extrabold leading-tight" style="{{ $display }}">{{ $greeting }}, {{ $firstName }}!</p>
            <p class="truncate text-[13px] font-medium" style="{{ $soft }}">Sua conta na {{ $tenant->name }}</p>
        </div>
    </div>

    {{-- Situação das cobranças: o mais importante primeiro --}}
    @if ($invoiceSummary !== null)
        @if ($nearest)
            <a href="{{ route('portal.invoices.show', $nearest) }}" class="ardesk-fade-up mt-5 block overflow-hidden rounded-[28px] p-5 transition active:scale-[0.99]"
               style="animation-delay: 40ms; {{ $late ? 'background: linear-gradient(135deg, #dc2626, #991b1b); color: #fff;' : 'background: linear-gradient(135deg, '.$btn.' 0%, color-mix(in srgb, '.$btn.' 65%, #000) 100%); color: '.$theme['text'].';' }}">
                <p class="text-[12px] font-extrabold uppercase tracking-[0.14em] opacity-75">{{ $late ? 'Cobrança atrasada' : 'Próxima cobrança' }}</p>
                <div class="mt-1 flex items-end justify-between gap-3">
                    <p class="text-[36px] font-extrabold leading-none tracking-tight" style="{{ $display }}">
                        <span class="text-[18px] opacity-70">R$</span> {{ number_format((float) $nearest->amount, 2, ',', '.') }}
                    </p>
                    <span class="mb-1 flex h-10 shrink-0 items-center gap-1.5 rounded-full bg-white px-4 text-[14px] font-extrabold" style="color: {{ $late ? '#b91c1c' : $btn }};">
                        Pagar
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                    </span>
                </div>
                <p class="mt-2 text-[13.5px] font-semibold opacity-85">
                    @if ($late) Venceu em {{ $nearest->due_date->format('d/m') }} · há {{ abs($daysToDue) }} {{ abs($daysToDue) === 1 ? 'dia' : 'dias' }}
                    @elseif ($daysToDue === 0) Vence hoje
                    @else Vence em {{ $nearest->due_date->format('d/m') }} · {{ $daysToDue === 1 ? 'amanhã' : 'faltam '.$daysToDue.' dias' }} @endif
                    @if ($invoiceSummary['count'] > 1) · +{{ $invoiceSummary['count'] - 1 }} em aberto @endif
                </p>
                <p class="mt-1 text-[12px] font-semibold opacity-75">PIX copia e cola, boleto ou cartão</p>
            </a>
        @else
            <div class="ardesk-fade-up mt-5 flex items-center gap-4 rounded-[28px] p-5" style="{{ $glass }} animation-delay: 40ms;">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-500 text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </span>
                <div>
                    <p class="text-[18px] font-extrabold leading-tight" style="{{ $display }}">Tudo em dia!</p>
                    <p class="text-[13.5px] font-medium" style="{{ $soft }}">Nenhuma cobrança em aberto.</p>
                </div>
            </div>
        @endif
    @endif

    {{-- Léo: o cliente já está identificado, então pergunta direto --}}
    @if ($tenant->hub_assistant_enabled)
        <div class="ardesk-fade-up mt-5" style="animation-delay: 70ms;">
            <livewire:portal.hub-chat />
        </div>
    @endif

    {{-- Próximo horário --}}
    @if ($nextAppointment)
        <a href="{{ route('portal.scheduling.index') }}" class="ardesk-fade-up mt-4 flex items-center gap-3.5 rounded-3xl p-4 transition active:scale-[0.99]"
           style="animation-delay: 90ms; background-color: color-mix(in srgb, {{ $btn }} 10%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $btn }} 28%, transparent);">
            <span class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl leading-none" style="{{ $primary }}">
                <span class="text-[20px] font-extrabold" style="{{ $display }}">{{ $nextAppointment->starts_at->format('d') }}</span>
                <span class="mt-0.5 text-[11px] font-bold uppercase">{{ $nextAppointment->starts_at->locale('pt_BR')->isoFormat('MMM') }}</span>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-[11.5px] font-extrabold uppercase tracking-[0.12em]" style="color: {{ $btn }};">Seu próximo horário</p>
                <p class="text-[16px] font-extrabold leading-tight">{{ $nextAppointment->starts_at->locale('pt_BR')->isoFormat('dddd') }}, às {{ $nextAppointment->starts_at->format('H:i') }}</p>
                <p class="truncate text-[12.5px] font-medium" style="{{ $soft }}">
                    {{ $nextAppointment->service?->name ?? 'Serviço' }}{{ $nextAppointment->professional ? ' · '.$nextAppointment->professional->name : '' }}
                </p>
            </div>
        </a>
    @endif

    {{-- Atalhos --}}
    <div class="mt-5 grid grid-cols-2 gap-2.5">
        @foreach ($tiles as $tile)
            <a href="{{ $tile['url'] }}" class="ardesk-fade-up group flex flex-col rounded-3xl p-4 transition active:scale-[0.98]"
               style="{{ $glass }} {{ $tile['alert'] ? 'box-shadow: inset 0 0 0 1.5px color-mix(in srgb, #ef4444 45%, transparent);' : '' }} animation-delay: {{ 110 + $loop->index * 40 }}ms;">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl transition group-hover:scale-105"
                      style="{{ $tile['alert'] ? 'background-color: color-mix(in srgb, #ef4444 14%, transparent); color: #dc2626;' : 'background-color: color-mix(in srgb, '.$btn.' 13%, transparent); color: '.$btn.';' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $tile['icon'] }}" /></svg>
                </span>
                <span class="mt-3 text-[15px] font-extrabold leading-tight">{{ $tile['label'] }}</span>
                <span class="mt-0.5 text-[12.5px] font-semibold {{ $tile['alert'] ? 'text-red-500' : '' }}" @unless ($tile['alert']) style="{{ $soft }}" @endunless>{{ $tile['sub'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Ajuda --}}
    @if ($whatsappUrl)
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="ardesk-fade-up mt-4 flex items-center gap-3.5 rounded-3xl p-4 transition active:scale-[0.99]" style="{{ $glass }} animation-delay: 300ms;">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[#25D366] text-white">
                @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-5 w-5'])
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-[15px] font-extrabold">Falar com a loja</span>
                <span class="block text-[12.5px] font-medium" style="{{ $soft }}">Dúvida ou problema? Chama no WhatsApp.</span>
            </span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 opacity-40"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
        </a>
    @endif
</div>
