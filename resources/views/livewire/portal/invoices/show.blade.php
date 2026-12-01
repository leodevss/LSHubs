@php
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 10%, transparent);";
    $soft = "color: color-mix(in srgb, {$fg} 62%, transparent);";
    $primary = "background-color: {$btn}; color: {$theme['text']};";
    $today = now()->startOfDay();
    $days = $today->diffInDays($invoice->due_date->copy()->startOfDay(), false);
    $isPaid = $invoice->status === 'pago';
    $isLate = ! $isPaid && ($invoice->status === 'atrasado' || $days < 0);
    $tone = $isPaid ? '#059669' : ($isLate ? '#dc2626' : $btn);
    [$int, $cents] = explode(',', number_format((float) $invoice->amount, 2, ',', '.'));
@endphp
<div class="mt-4">
    @include('livewire.portal._page-head', ['back' => route('portal.invoices.index'), 'title' => $invoice->description ?: 'Cobrança', 'subtitle' => $invoice->installmentLabel()])

    {{-- Valor + situação --}}
    <div class="ardesk-fade-up overflow-hidden rounded-[28px]" style="{{ $glass }} animation-delay: 40ms;">
        <div class="h-1.5" style="background-color: {{ $tone }};"></div>
        <div class="p-6 text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-extrabold" style="background-color: color-mix(in srgb, {{ $tone }} 14%, transparent); color: {{ $tone }};">
                <span class="h-1.5 w-1.5 rounded-full" style="background-color: {{ $tone }};"></span>
                {{ $isPaid ? 'Paga' : ($isLate ? 'Atrasada' : 'Em aberto') }}
            </span>
            <p class="mt-3 text-[44px] font-extrabold leading-none tracking-tight" style="{{ $display }}">
                <span class="text-[22px] align-top opacity-60">R$</span> {{ $int }}<span class="text-[24px]">,{{ $cents }}</span>
            </p>
            <p class="mt-3 text-[14.5px] font-semibold" style="{{ $soft }}">
                @if ($isPaid)
                    Paga em {{ ($invoice->paid_at ?? $invoice->due_date)->format('d/m/Y') }}. Obrigado!
                @elseif ($days === 0)
                    Vence <b style="color: {{ $fg }}">hoje</b>
                @elseif ($days > 0)
                    Vence em {{ $invoice->due_date->format('d/m/Y') }} · {{ $days === 1 ? 'amanhã' : 'faltam '.$days.' dias' }}
                @else
                    Venceu em {{ $invoice->due_date->format('d/m/Y') }} · há {{ abs($days) }} {{ abs($days) === 1 ? 'dia' : 'dias' }}
                @endif
            </p>
        </div>
    </div>

    {{-- Pagar --}}
    @if (! $isPaid)
        @if ($invoice->asaas_payment_link || $invoice->asaas_charge_id)
            <div wire:init="loadPix" class="ardesk-fade-up mt-4 space-y-3" style="animation-delay: 80ms;">

                {{-- PIX: o jeito mais rápido --}}
                @if ($pix === null)
                    <div class="flex items-center gap-3 rounded-3xl p-5" style="{{ $glass }}">
                        <span class="h-10 w-10 animate-pulse rounded-xl" style="background-color: color-mix(in srgb, {{ $fg }} 10%, transparent);"></span>
                        <span class="text-[14px] font-semibold" style="{{ $soft }}">Gerando o PIX...</span>
                    </div>
                @elseif (! empty($pix['payload']))
                    <div class="rounded-3xl p-5" style="{{ $glass }}" x-data="{ copied: false, qr: false }">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" style="background-color: color-mix(in srgb, #32bcad 18%, transparent); color: #1b8f84;">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor"><path d="M17.6 16.5a2.9 2.9 0 0 1-2.06-.85l-2.98-2.98a.57.57 0 0 0-.79 0l-2.99 2.99a2.9 2.9 0 0 1-2.06.85h-.59l3.77 3.77a3 3 0 0 0 4.25 0l3.78-3.78h-.32ZM6.72 7.48c.78 0 1.51.3 2.06.85l2.99 2.99c.22.22.57.22.79 0l2.98-2.98a2.9 2.9 0 0 1 2.06-.86h.36L14.12 3.7a3 3 0 0 0-4.25 0L6.12 7.48h.6Zm13.58 2.39-2.28-2.29a.44.44 0 0 1-.16.03H16.6c-.53 0-1.04.21-1.41.59l-2.98 2.98c-.28.28-.65.42-1.02.42-.37 0-.74-.14-1.02-.42l-2.99-2.99a2 2 0 0 0-1.41-.58h-1.28a.44.44 0 0 1-.15-.03L2.03 9.87a3 3 0 0 0 0 4.25l2.3 2.3a.44.44 0 0 1 .15-.04h1.28c.53 0 1.04-.21 1.41-.58l2.99-2.99a1.47 1.47 0 0 1 2.04 0l2.98 2.98c.38.38.88.59 1.41.59h1.26c.06 0 .11.01.16.03l2.28-2.28a3 3 0 0 0 0-4.26Z"/></svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[16px] font-extrabold leading-tight">Pagar com PIX</p>
                                <p class="text-[12.5px] font-medium" style="{{ $soft }}">Na hora, a baixa é automática.</p>
                            </div>
                        </div>
                        <button type="button" @click="navigator.clipboard.writeText(@js($pix['payload'])); copied = true; setTimeout(() => copied = false, 2500)"
                                class="ardesk-shine mt-4 flex h-[3.25rem] w-full items-center justify-center gap-2 rounded-2xl text-[15.5px] font-extrabold transition hover:brightness-110 active:scale-[0.985]" style="{{ $primary }}">
                            <svg x-show="! copied" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" /></svg>
                            <span x-text="copied ? 'Código copiado! Cole no app do banco' : 'Copiar código PIX'"></span>
                        </button>
                        @if (! empty($pix['image']))
                            <button type="button" @click="qr = ! qr" class="mt-2 w-full py-2 text-[13px] font-bold" style="color: {{ $btn }};" x-text="qr ? 'Esconder QR code' : 'Mostrar QR code (pagar de outro celular)'"></button>
                            <div x-show="qr" x-collapse x-cloak class="flex justify-center pt-2">
                                <img src="data:image/png;base64,{{ $pix['image'] }}" alt="QR code do PIX" class="h-52 w-52 rounded-2xl bg-white p-2">
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Boleto / cartão --}}
                @if ($invoice->asaas_boleto_url || $invoice->asaas_payment_link)
                    <div class="grid {{ $invoice->asaas_boleto_url && $invoice->asaas_payment_link ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5">
                        @if ($invoice->asaas_boleto_url)
                            <a href="{{ $invoice->asaas_boleto_url }}" target="_blank" rel="noopener" class="flex h-12 items-center justify-center gap-2 rounded-2xl text-[14px] font-bold transition hover:brightness-110" style="{{ empty($pix['payload']) && ! $invoice->asaas_payment_link ? $primary : $glass }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4.5 w-4.5 h-[18px] w-[18px]"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5M3.75 19.125c0 .621.504 1.125 1.125 1.125h4.5m10.875-16.5h-4.5m4.5 15.375c0 .621-.504 1.125-1.125 1.125h-4.5M7.5 8.25v7.5m3-7.5v7.5m3-7.5v7.5m3-7.5v7.5" /></svg>
                                Boleto (PDF)
                            </a>
                        @endif
                        @if ($invoice->asaas_payment_link)
                            <a href="{{ $invoice->asaas_payment_link }}" target="_blank" rel="noopener" class="flex h-12 items-center justify-center gap-2 rounded-2xl text-[14px] font-bold transition hover:brightness-110" style="{{ empty($pix['payload']) && $pix !== null ? $primary : $glass }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-[18px] w-[18px]"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" /></svg>
                                {{ empty($pix['payload']) && $pix !== null ? 'Pagar agora' : 'Outras formas' }}
                            </a>
                        @endif
                    </div>
                @endif
                <p class="px-2 text-center text-[12px] font-medium" style="{{ $soft }}">Pagou? A confirmação aparece aqui sozinha em alguns minutos.</p>
            </div>
        @else
            <div class="ardesk-fade-up mt-4 rounded-3xl p-5 text-center text-[14px] font-medium" style="{{ $glass }} {{ $soft }}">
                O link de pagamento dessa cobrança ainda não foi gerado. Fale com a loja se precisar pagar agora.
            </div>
        @endif
    @elseif ($invoice->asaas_payment_link)
        <a href="{{ $invoice->asaas_payment_link }}" target="_blank" rel="noopener" class="ardesk-fade-up mt-4 flex h-12 items-center justify-center gap-2 rounded-2xl text-[14px] font-bold" style="{{ $glass }}">
            Ver comprovante
        </a>
    @endif

    {{-- Parcelas do mesmo plano --}}
    @if ($planInvoices->count() > 1)
        @php
            $paidCount = $planInvoices->where('status', 'pago')->count();
        @endphp
        <div class="ardesk-fade-up mt-4 rounded-3xl p-5" style="{{ $glass }} animation-delay: 120ms;">
            <div class="flex items-center justify-between">
                <p class="text-[15px] font-extrabold">Parcelas</p>
                <p class="text-[12.5px] font-bold" style="{{ $soft }}">{{ $paidCount }} de {{ $planInvoices->count() }} pagas</p>
            </div>
            <div class="mt-3 flex gap-1">
                @foreach ($planInvoices as $pi)
                    <span class="h-1.5 flex-1 rounded-full" style="background-color: {{ $pi->status === 'pago' ? '#10b981' : ($pi->status === 'atrasado' ? '#ef4444' : 'color-mix(in srgb, '.$fg.' 14%, transparent)') }};"></span>
                @endforeach
            </div>
            <div class="mt-4 space-y-1">
                @foreach ($planInvoices as $pi)
                    <a href="{{ route('portal.invoices.show', $pi) }}" class="flex items-center justify-between gap-3 rounded-xl px-2 py-2 text-[13.5px] transition {{ $pi->id === $invoice->id ? 'font-extrabold' : 'font-medium' }}"
                       style="{{ $pi->id === $invoice->id ? 'background-color: color-mix(in srgb, '.$btn.' 10%, transparent);' : '' }}">
                        <span class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full text-[10.5px] font-extrabold"
                                  style="{{ $pi->status === 'pago' ? 'background-color: #10b981; color: #fff;' : 'background-color: color-mix(in srgb, '.$fg.' 10%, transparent);' }}">
                                @if ($pi->status === 'pago') ✓ @else {{ $pi->installment_number }} @endif
                            </span>
                            <span>Parcela {{ $pi->installment_number }}/{{ $pi->installment_total }} <span class="font-medium" style="{{ $soft }}">· {{ $pi->due_date->format('d/m/Y') }}</span></span>
                        </span>
                        <span class="tabular-nums {{ $pi->status === 'atrasado' ? 'text-red-500' : '' }}">R$ {{ number_format((float) $pi->amount, 2, ',', '.') }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
