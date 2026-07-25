<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Profissionais</h1>
        <p class="text-sm text-slate-500 mt-1">Cada um com seu próprio horário de atendimento.</p>
    </div>

    <div class="max-w-lg space-y-4">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-2 space-y-1">
            @forelse ($professionals as $professional)
                <div class="rounded-xl px-3 py-3 flex items-center gap-3 {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                    @if ($professional->photoUrl())
                        <img src="{{ $professional->photoUrl() }}" class="h-9 w-9 rounded-full object-cover ring-1 ring-white/10 shrink-0">
                    @else
                        <div class="h-9 w-9 rounded-full bg-black/30 ring-1 ring-white/10 flex items-center justify-center text-xs text-slate-500 shrink-0">
                            {{ mb_substr($professional->name, 0, 1) }}
                        </div>
                    @endif
                    <a href="{{ route('admin.professionals.edit', $professional) }}" wire:navigate class="flex-1 min-w-0 text-sm font-medium hover:underline truncate">
                        {{ $professional->name }}
                    </a>
                    <button type="button" wire:click="toggleActive({{ $professional->id }})"
                            @class([
                                'text-xs font-medium px-2.5 py-1 rounded-full shrink-0 transition',
                                'bg-emerald-500/10 text-emerald-400' => $professional->active,
                                'bg-white/5 text-slate-500' => ! $professional->active,
                            ])>
                        {{ $professional->active ? 'Ativo' : 'Inativo' }}
                    </button>
                    <button type="button" wire:click="deleteProfessional({{ $professional->id }})" wire:confirm="Excluir esse profissional?"
                            class="shrink-0 rounded-lg ring-1 ring-red-900/50 text-red-400 px-2 py-1 text-xs hover:bg-red-500/10 transition">✕</button>
                </div>
            @empty
                <p class="text-center text-sm text-slate-500 py-8">Nenhum profissional cadastrado ainda.</p>
            @endforelse
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-sm font-semibold mb-3">Adicionar profissional</h2>
            <div class="flex gap-2">
                <input type="text" wire:model="newName" placeholder="Nome" wire:keydown.enter="addProfessional"
                       class="flex-1 rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                <button type="button" wire:click="addProfessional"
                        class="shrink-0 rounded-xl bg-slate-100 text-slate-950 font-medium px-4 py-2.5 text-sm hover:bg-white transition">
                    Adicionar
                </button>
            </div>
            @error('newName') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
