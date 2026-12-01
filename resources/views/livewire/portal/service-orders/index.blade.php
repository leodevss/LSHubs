@php
    $badge = ['aberta' => ['Aberta', '#0284c7'], 'em_andamento' => ['Em andamento', '#d97706'], 'concluida' => ['Concluída', '#059669'], 'cancelada' => ['Cancelada', '#dc2626']];
    $card = 'background-color: color-mix(in srgb, '.$theme['foreground'].' 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, '.$theme['foreground'].' 10%, transparent);';
@endphp
<div class="mt-4">
    @include('livewire.portal._page-head', ['title' => 'Seus serviços', 'subtitle' => 'O que está em andamento e tudo o que já foi feito pra você.'])

    <div class="space-y-2.5">
        @forelse ($serviceOrders as $order)
            @php([$label, $color] = $badge[$order->status] ?? [ucfirst($order->status), '#64748b'])
            <div class="rounded-2xl p-4" style="{{ $card }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[15px] font-bold leading-snug">{{ $order->description ?: 'Serviço #'.$order->id }}</div>
                        <div class="mt-1 text-[12.5px] opacity-60">
                            {{ $order->completed_at ? 'Concluído em '.$order->completed_at->format('d/m/Y') : 'Aberto em '.$order->created_at->format('d/m/Y') }}
                            @if ($order->value) · R$ {{ number_format((float) $order->value, 2, ',', '.') }}@endif
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[11.5px] font-bold" style="background-color: color-mix(in srgb, {{ $color }} 14%, transparent); color: {{ $color }};">{{ $label }}</span>
                </div>
                @if ($order->attachment_path)
                    <a href="{{ $order->attachmentUrl() }}" target="_blank" rel="noopener"
                       class="mt-3 inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[12.5px] font-bold" style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                        Ver documento
                    </a>
                @endif
            </div>
        @empty
            <div class="rounded-2xl p-8 text-center text-sm opacity-60" style="{{ $card }}">Nenhum serviço registrado ainda.</div>
        @endforelse
    </div>
</div>
