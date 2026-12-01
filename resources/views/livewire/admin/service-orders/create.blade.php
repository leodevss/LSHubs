<div>
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.service-orders.index') }}" class="text-slate-500 hover:text-slate-700 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <h1 class="text-2xl font-semibold tracking-tight">Nova Ordem de Serviço</h1>
    </div>

    <form wire:submit="save" class="max-w-lg rounded-2xl bg-white ring-1 ring-slate-200 p-5 space-y-4">
        <div>
            <label class="text-sm text-slate-500 block mb-1.5">Cliente</label>
            <select wire:model="customerId" class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 px-3.5 py-2.5 text-sm">
                <option value="">Selecione...</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->cpf }})</option>
                @endforeach
            </select>
            @error('customerId') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
        </div>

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
                <select wire:model="status" class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 px-3.5 py-2.5 text-sm">
                    <option value="aberta">Aberta</option>
                    <option value="em_andamento">Em andamento</option>
                    <option value="concluida">Concluída</option>
                    <option value="cancelada">Cancelada</option>
                </select>
            </div>
        </div>

        <div>
            <label class="text-sm text-slate-500 block mb-1.5">Anexo (PDF, opcional)</label>
            <p class="text-xs text-slate-400 mb-2">Se a OS já foi gerada em outro sistema, anexe o PDF aqui.</p>
            <input type="file" wire:model="attachment" accept="application/pdf"
                   class="text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:text-slate-700">
            @error('attachment') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
            <div wire:loading wire:target="attachment" class="text-xs text-slate-500 mt-1">Enviando...</div>
        </div>

        <button type="submit" class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm hover:bg-[#188a5e] transition">
            Criar Ordem de Serviço
        </button>
    </form>
</div>
