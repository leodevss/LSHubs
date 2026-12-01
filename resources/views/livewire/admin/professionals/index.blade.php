@php
    $palette = ['#10b981', '#0ea5e9', '#6366f1', '#ec4899', '#f59e0b', '#14b8a6', '#8b5cf6', '#ef4444'];
    $dayNames = ['mon' => 'Seg', 'tue' => 'Ter', 'wed' => 'Qua', 'thu' => 'Qui', 'fri' => 'Sex', 'sat' => 'Sáb', 'sun' => 'Dom'];
@endphp
<div>
    <div class="mb-6">
        <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Profissionais</h1>
        <p class="text-sm text-neutral-500 mt-1">Cada um com sua própria agenda — o cliente escolhe com quem quer ser atendido.</p>
    </div>

    <form wire:submit="addProfessional" class="mb-5 flex gap-2">
        <input type="text" wire:model="newName" placeholder="Nome do novo profissional"
               class="min-w-0 flex-1 rounded-xl bg-white ring-1 ring-neutral-200 border-0 focus:ring-2 focus:ring-emerald-400/40 px-4 py-2.5 text-[16px] sm:text-sm">
        <button type="submit" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-[#1f9e6b] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#188a5e] transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Adicionar
        </button>
    </form>
    @error('newName') <p class="-mt-3 mb-4 text-xs text-red-600">{{ $message }}</p> @enderror

    @if ($professionals->isEmpty())
        <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-14 px-6">
            <p class="text-sm font-bold text-neutral-800">Nenhum profissional cadastrado ainda</p>
            <p class="mt-1 text-sm text-neutral-500">Adicione quem atende — depois defina os horários de cada um.</p>
        </div>
    @else
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($professionals as $professional)
                @php($color = $palette[$professional->id % count($palette)])
                @php($days = collect($professional->working_hours ?? [])->filter(fn ($h) => ! empty($h['open']) && ! empty($h['close']))->keys())
                <div wire:key="p-{{ $professional->id }}" class="rounded-3xl bg-white ring-1 ring-neutral-200/70 p-5 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)] {{ $professional->active ? '' : 'opacity-60' }}">
                    <div class="flex items-center gap-3.5">
                        @if ($professional->photoUrl())
                            <img src="{{ $professional->photoUrl() }}" alt="" class="h-14 w-14 shrink-0 rounded-2xl object-cover">
                        @else
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl text-xl font-extrabold" style="background-color: color-mix(in srgb, {{ $color }} 14%, white); color: {{ $color }};">{{ mb_strtoupper(mb_substr($professional->name, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.professionals.edit', $professional) }}" wire:navigate class="block truncate text-[15.5px] font-bold text-neutral-900 hover:underline">{{ $professional->name }}</a>
                            <div class="text-[12.5px] font-medium {{ $professional->active ? 'text-emerald-600' : 'text-neutral-400' }}">{{ $professional->active ? 'Atendendo' : 'Fora da agenda' }}</div>
                        </div>
                        <button type="button" wire:click="toggleActive({{ $professional->id }})" aria-label="Ativar ou pausar"
                                @class(['relative inline-flex h-5 w-9 shrink-0 rounded-full transition', 'bg-emerald-500' => $professional->active, 'bg-neutral-300' => ! $professional->active])>
                            <span @class(['absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all', 'left-[1.125rem]' => $professional->active, 'left-0.5' => ! $professional->active])></span>
                        </button>
                    </div>
                    <div class="mt-4 flex gap-1">
                        @foreach ($dayNames as $key => $label)
                            <span @class(['flex-1 rounded-lg py-1 text-center text-[11px] font-bold', 'bg-emerald-50 text-emerald-700' => $days->contains($key), 'bg-neutral-50 text-neutral-300' => ! $days->contains($key)])>{{ $label }}</span>
                        @endforeach
                    </div>
                    <div class="mt-4 flex items-center gap-2">
                        <a href="{{ route('admin.professionals.edit', $professional) }}" wire:navigate class="flex-1 rounded-xl bg-neutral-900 py-2 text-center text-[13px] font-bold text-white hover:bg-neutral-700 transition">
                            {{ $days->isEmpty() ? 'Definir horários' : 'Editar horários' }}
                        </a>
                        <button type="button" wire:click="deleteProfessional({{ $professional->id }})" wire:confirm="Excluir esse profissional?" aria-label="Excluir"
                                class="rounded-xl p-2 text-neutral-400 ring-1 ring-neutral-200 hover:bg-red-50 hover:text-red-600 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
