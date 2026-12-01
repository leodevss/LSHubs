{{-- Uma cobrança -- avulsa ou parcela dentro de um grupo aberto. --}}
@php
    $status = [
        'pago' => ['Pago', 'bg-emerald-50 text-emerald-700'],
        'pendente' => ['Em aberto', 'bg-amber-50 text-amber-700'],
        'atrasado' => ['Atrasado', 'bg-red-50 text-red-600'],
    ][$invoice->status] ?? [ucfirst($invoice->status), 'bg-neutral-100 text-neutral-600'];
    $info = collect([$invoice->installmentLabel(), $invoice->description])->filter()->implode(' · ');
@endphp
<div class="border-t border-neutral-100 px-5 sm:px-6 py-3.5" wire:key="invoice-{{ $invoice->id }}">
    <div class="flex items-center gap-3">
        <div class="min-w-0 flex-1">
            <div class="flex items-baseline gap-2">
                <span class="text-[15px] font-extrabold tabular-nums text-neutral-900">R$ {{ number_format($invoice->amount, 2, ',', '.') }}</span>
                <span class="text-[12px] text-neutral-400 tabular-nums">{{ $invoice->status === 'pago' && $invoice->paid_at ? 'pago em '.$invoice->paid_at->format('d/m/Y') : 'vence '.$invoice->due_date->format('d/m/Y') }}</span>
            </div>
            @if ($info)
                <div class="truncate text-[12.5px] text-neutral-500">{{ $info }}</div>
            @endif
        </div>
        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11.5px] font-bold {{ $status[1] }}">{{ $status[0] }}</span>
    </div>

    @if ($invoice->status === 'pago' && ($invoice->receipt_url || $invoice->receipt_sent_at || $invoice->paid_via === 'manual'))
        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[12px] font-semibold">
            @if ($invoice->receipt_url)
                <a href="{{ $invoice->receipt_url }}" target="_blank" rel="noopener" class="text-sky-700 hover:text-sky-900">Ver comprovante</a>
            @endif
            @if ($invoice->paid_via === 'manual')
                <span class="text-neutral-400">Recebido por fora (marcado no painel)</span>
            @endif
            @if ($invoice->receipt_sent_at)
                <span class="inline-flex items-center gap-1 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    Comprovante enviado no WhatsApp
                </span>
            @endif
        </div>
    @endif

    @if ($invoice->asaas_payment_link || ($asaasConfigured && $invoice->status !== 'pago') || $invoice->status !== 'pago' || $invoice->dunning_requested_at || $invoice->isEligibleForDunning())
        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[12px] font-semibold">
            @if ($invoice->asaas_payment_link)
                <a href="{{ $invoice->asaas_payment_link }}" target="_blank" rel="noopener" class="text-sky-700 hover:text-sky-900">Ver boleto/PIX</a>
            @elseif ($asaasConfigured && $invoice->status !== 'pago')
                <button type="button" wire:click="syncInvoiceToAsaas({{ $invoice->id }})" wire:loading.attr="disabled" wire:target="syncInvoiceToAsaas({{ $invoice->id }})"
                        class="text-sky-700 hover:text-sky-900 disabled:opacity-50">Gerar no Asaas</button>
            @endif

            @if ($invoice->dunning_requested_at)
                <span class="text-orange-500">Enviada pro Serasa em {{ $invoice->dunning_requested_at->format('d/m/Y') }}</span>
            @elseif ($invoice->isEligibleForDunning())
                <button type="button" wire:click="sendToSerasa({{ $invoice->id }})"
                        wire:confirm="Enviar esta cobrança pro Serasa? O Asaas vai notificar o cliente antes, conforme exige a lei, mas isso é uma ação séria contra o CPF dele. Confirma?"
                        wire:loading.attr="disabled" wire:target="sendToSerasa({{ $invoice->id }})"
                        class="text-orange-500 hover:text-orange-700 disabled:opacity-50">Enviar pro Serasa</button>
            @endif

            @if ($invoice->status !== 'pago')
                <button type="button" wire:click="markPaid({{ $invoice->id }})"
                        wire:confirm="Marcar a cobrança de R$ {{ number_format($invoice->amount, 2, ',', '.') }} como paga (recebeu em dinheiro ou PIX direto)?{{ $invoice->asaas_charge_id ? ' Ela também será baixada no Asaas.' : '' }}{{ $customer->phone && $paymentReceiptEnabled ? ' O cliente recebe a confirmação no WhatsApp.' : '' }}"
                        wire:loading.attr="disabled" wire:target="markPaid({{ $invoice->id }})"
                        class="text-emerald-700 hover:text-emerald-900 disabled:opacity-50">Marcar como pago</button>
                <button type="button" wire:click="deleteInvoice({{ $invoice->id }})"
                        wire:confirm="Apagar esta cobrança de R$ {{ number_format($invoice->amount, 2, ',', '.') }}?{{ $invoice->asaas_charge_id ? ' A cobrança correspondente no Asaas também será excluída.' : '' }}"
                        wire:loading.attr="disabled" wire:target="deleteInvoice({{ $invoice->id }})"
                        class="ml-auto text-neutral-400 hover:text-red-600 disabled:opacity-50">Apagar</button>
            @endif
        </div>
    @endif
</div>
