<div class="mt-4">
    <h1 class="text-lg font-medium mb-6">Serviços</h1>

    <div class="space-y-2">
        @forelse ($serviceOrders as $order)
            <div class="rounded-lg px-4 py-3"
                 style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                <div class="flex items-center justify-between gap-3">
                    <div class="text-sm flex-1">{{ $order->description }}</div>
                    <span @class([
                        'text-xs shrink-0' => true,
                        'text-slate-400' => $order->status === 'aberta',
                        'text-sky-400' => $order->status === 'em_andamento',
                        'text-emerald-400' => $order->status === 'concluida',
                        'text-red-400' => $order->status === 'cancelada',
                    ])>{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
                </div>
                <div class="flex items-center justify-between mt-1.5">
                    <div class="text-xs opacity-60">{{ $order->created_at->format('d/m/Y') }}</div>
                    @if ($order->attachment_path)
                        <a href="{{ $order->attachmentUrl() }}" target="_blank" rel="noopener" class="text-xs underline opacity-80 hover:opacity-100">
                            Ver anexo
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm opacity-50">Nenhuma ordem de serviço encontrada.</p>
        @endforelse
    </div>
</div>
