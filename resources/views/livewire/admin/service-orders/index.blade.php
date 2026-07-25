<div>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Ordens de Serviço</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $serviceOrders->count() }} ordem(ns) registrada(s).</p>
        </div>
        <a href="{{ route('admin.service-orders.create') }}" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-4 py-2.5 text-sm hover:bg-white transition">
            + Nova OS
        </a>
    </div>

    <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
        @forelse ($serviceOrders as $order)
            <a href="{{ route('admin.service-orders.show', $order) }}"
               class="flex items-center gap-4 px-5 py-4 hover:bg-white/[0.03] transition {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium">{{ $order->customer->name }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ \Illuminate\Support\Str::limit($order->description, 60) }}</div>
                </div>
                @if ($order->attachment_path)
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4 text-red-400 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                @endif
                <div class="text-sm text-slate-400 w-28 text-right">
                    {{ $order->value ? 'R$ '.number_format($order->value, 2, ',', '.') : '—' }}
                </div>
                <span @class([
                    'text-xs font-medium px-2.5 py-1 rounded-full shrink-0' => true,
                    'bg-slate-500/10 text-slate-400' => $order->status === 'aberta',
                    'bg-sky-500/10 text-sky-400' => $order->status === 'em_andamento',
                    'bg-emerald-500/10 text-emerald-400' => $order->status === 'concluida',
                    'bg-red-500/10 text-red-400' => $order->status === 'cancelada',
                ])>
                    {{ str_replace('_', ' ', ucfirst($order->status)) }}
                </span>
            </a>
        @empty
            <div class="px-5 py-10 text-center text-sm text-slate-500">Nenhuma ordem de serviço.</div>
        @endforelse
    </div>
</div>
