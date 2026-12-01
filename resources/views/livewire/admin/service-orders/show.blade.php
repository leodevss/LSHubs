<div>
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.customers.show', $order->customer) }}" class="text-slate-500 hover:text-slate-700 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <div class="flex-1">
            <h1 class="text-xl font-semibold tracking-tight">Ordem de Serviço</h1>
            <p class="text-sm text-slate-500">{{ $order->customer->name }}</p>
        </div>
        <button type="button" wire:click="deleteOrder" wire:confirm="Excluir esta ordem de serviço? Isso não pode ser desfeito."
                class="rounded-xl ring-1 ring-red-200 text-red-600 px-3 py-2 text-xs hover:bg-red-500/10 transition">
            Excluir
        </button>
    </div>

    <form wire:submit="save" class="max-w-lg rounded-2xl bg-white ring-1 ring-slate-200 p-5 space-y-4">
        <div>
            <label class="text-sm text-slate-500 block mb-1.5">Descrição</label>
            <textarea wire:model="description" rows="3" class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"></textarea>
            @error('description') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="text-sm text-slate-500 block mb-1.5">Valor (R$)</label>
                <input type="text" wire:model="value" placeholder="150.00" class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('value') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-sm text-slate-500 block mb-1.5">Status</label>
                <div class="grid grid-cols-2 gap-1.5">
                    @foreach (['aberta' => ['Aberta', 'bg-sky-500'], 'em_andamento' => ['Em andamento', 'bg-amber-500'], 'concluida' => ['Concluída', 'bg-emerald-500'], 'cancelada' => ['Cancelada', 'bg-red-500']] as $key => [$label, $dot])
                        <button type="button" wire:click="$set('status', '{{ $key }}')"
                                @class(['flex items-center gap-1.5 rounded-xl px-2.5 py-2 text-[12.5px] font-bold transition',
                                        'bg-neutral-900 text-white' => $status === $key,
                                        'bg-slate-50 ring-1 ring-slate-200 text-slate-600 hover:text-slate-900' => $status !== $key])>
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $dot }}"></span>{{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div>
            <label class="text-sm text-slate-500 block mb-1.5">Anexo (PDF)</label>

            @if ($order->attachment_path)
                <div class="flex items-center gap-3 rounded-xl bg-slate-50 ring-1 ring-slate-200 px-4 py-3 mb-2">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5 text-red-600 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    <a href="{{ $order->attachmentUrl() }}" target="_blank" rel="noopener" class="text-sm flex-1 hover:underline">
                        Ver anexo atual
                    </a>
                    <button type="button" wire:click="removeAttachment" wire:confirm="Remover o anexo desta OS?"
                            class="text-xs text-red-600 hover:text-red-800 transition">Remover</button>
                </div>
            @else
                <p class="text-sm text-slate-500 mb-2">Nenhum anexo enviado.</p>
            @endif

            <input type="file" wire:model="attachment" accept="application/pdf"
                   class="text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:text-slate-700">
            @error('attachment') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
            <div wire:loading wire:target="attachment" class="text-xs text-slate-500 mt-1">Enviando...</div>
        </div>

        <button type="submit" class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm hover:bg-[#188a5e] transition">
            Salvar
        </button>
        <span x-data="{ shown: false }" x-on:order-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-700 ml-2">Salvo!</span>
    </form>
</div>
