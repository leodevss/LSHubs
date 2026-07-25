<div>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Orçamentos</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $quotes->count() }} orçamento(s) criado(s).</p>
        </div>
        <a href="{{ route('admin.quotes.create') }}" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-4 py-2.5 text-sm hover:bg-white transition">
            + Novo Orçamento
        </a>
    </div>

    <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
        @forelse ($quotes as $quote)
            <a href="{{ route('admin.quotes.show', $quote) }}"
               class="flex items-center gap-4 px-5 py-4 hover:bg-white/[0.03] transition {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium truncate">{{ $quote->client_name }}</div>
                    <div class="text-xs text-slate-500">{{ $quote->created_at->format('d/m/Y') }} · {{ $quote->items->count() }} item(ns)</div>
                </div>
                <div class="text-sm text-slate-400">R$ {{ $quote->total() }}</div>
            </a>
        @empty
            <div class="px-5 py-10 text-center text-sm text-slate-500">Nenhum orçamento criado ainda.</div>
        @endforelse
    </div>
</div>
