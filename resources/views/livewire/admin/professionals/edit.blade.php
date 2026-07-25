<div>
    <div class="mb-6">
        <a href="{{ route('admin.professionals.index') }}" wire:navigate class="text-sm text-slate-500 hover:text-slate-300 transition">&larr; Profissionais</a>
        <h1 class="text-2xl font-semibold tracking-tight mt-2">{{ $professional->name }}</h1>
        <p class="text-sm text-slate-500 mt-1">Foto e horários de atendimento deste profissional.</p>
    </div>

    <form wire:submit="save" class="space-y-4 max-w-lg">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-4">
            <div>
                <span class="text-sm text-slate-400 block mb-1.5">Nome</span>
                <input type="text" wire:model="name"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('name') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
            </div>

            <div class="pt-2 border-t border-white/5">
                <span class="text-sm text-slate-400 block mb-2">Foto</span>
                <div class="flex items-center gap-4">
                    @if ($photo)
                        <img src="{{ $photo->temporaryUrl() }}" class="h-16 w-16 rounded-full object-cover ring-1 ring-white/10">
                    @elseif ($currentPhotoUrl)
                        <img src="{{ $currentPhotoUrl }}" class="h-16 w-16 rounded-full object-cover ring-1 ring-white/10">
                    @else
                        <div class="h-16 w-16 rounded-full bg-black/30 ring-1 ring-white/10 flex items-center justify-center text-slate-500 text-xs">Sem foto</div>
                    @endif
                    <div>
                        <input type="file" wire:model="photo" accept="image/png,image/jpeg,image/webp"
                               class="text-sm text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-sm file:text-slate-200">
                        <p class="text-xs text-slate-600 mt-1">JPG, PNG ou WEBP, até 8MB.</p>
                        <div wire:loading wire:target="photo" class="text-xs text-slate-500 mt-1">Enviando...</div>
                    </div>
                </div>
                @error('photo') <p class="text-sm text-red-400 mt-2">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-2 space-y-1">
            @foreach ($dayLabels as $day => $label)
                <div class="rounded-xl px-3 py-3 flex items-center gap-3 {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                    <label class="flex items-center gap-3 text-sm w-32 shrink-0">
                        <input type="checkbox" wire:model="schedule.{{ $day }}.enabled" class="rounded">
                        {{ $label }}
                    </label>

                    @if ($schedule[$day]['enabled'])
                        <div class="flex items-center gap-2 flex-1">
                            <input type="time" wire:model="schedule.{{ $day }}.open"
                                   class="rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                            <span class="text-slate-600 text-xs">até</span>
                            <input type="time" wire:model="schedule.{{ $day }}.close"
                                   class="rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        </div>
                        @error("schedule.{$day}.close") <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    @else
                        <span class="text-xs text-slate-600">Fechado</span>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="save,photo"
                    class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-white transition">
                <span wire:loading.remove wire:target="save">Salvar</span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
            <span x-data="{ shown: false }" x-on:saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-400">Salvo!</span>
        </div>
    </form>
</div>
