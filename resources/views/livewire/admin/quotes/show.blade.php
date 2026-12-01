<div>
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.quotes.index') }}" class="text-slate-500 hover:text-slate-700 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <div class="flex-1">
            <h1 class="text-xl font-semibold tracking-tight">{{ $quote->client_name }}</h1>
            <p class="text-sm text-slate-500">Orçamento #{{ $quote->id }} · {{ $quote->created_at->format('d/m/Y') }}</p>
        </div>
        <a href="{{ route('admin.quotes.pdf', $quote) }}" target="_blank"
           class="rounded-xl bg-[#1f9e6b] text-white font-medium px-4 py-2.5 text-sm hover:bg-[#188a5e] transition">
            Baixar PDF
        </a>
        <button type="button" wire:click="deleteQuote" wire:confirm="Excluir este orçamento?"
                class="rounded-xl ring-1 ring-red-200 text-red-600 px-3 py-2 text-xs hover:bg-red-500/10 transition">
            Excluir
        </button>
    </div>

    <div class="max-w-lg space-y-4">
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5">
            <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Cliente</h2>
            <div class="text-sm space-y-1">
                <div>{{ $quote->client_name }}</div>
                @if ($quote->client_location)<div class="text-slate-500">{{ $quote->client_location }}</div>@endif
                @if ($quote->client_contact)<div class="text-slate-500">{{ $quote->client_contact }}</div>@endif
            </div>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 overflow-hidden">
            <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide p-4 pb-2">Itens</h2>
            @foreach ($quote->items as $item)
                <div class="flex items-center gap-3 px-4 py-2.5 {{ ! $loop->last ? 'border-b border-slate-200' : '' }} text-sm">
                    <div class="flex-1">{{ $item->description }}</div>
                    <div class="text-slate-500 text-xs">{{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }}x</div>
                    <div class="w-24 text-right">R$ {{ number_format($item->subtotal(), 2, ',', '.') }}</div>
                </div>
            @endforeach
            <div class="flex items-center gap-3 px-4 py-3 border-t border-slate-200 text-sm font-semibold">
                <div class="flex-1">Total</div>
                <div>R$ {{ $quote->total() }}</div>
            </div>
        </div>

        @if ($quote->notes)
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5">
                <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Observações</h2>
                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $quote->notes }}</p>
            </div>
        @endif
    </div>
</div>
