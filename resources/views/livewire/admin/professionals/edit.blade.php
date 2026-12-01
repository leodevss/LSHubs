<div>
    <div class="mb-6">
        <a href="{{ route('admin.professionals.index') }}" wire:navigate class="text-sm text-slate-500 hover:text-slate-700 transition">&larr; Profissionais</a>
        <h1 class="text-2xl font-semibold tracking-tight mt-2">{{ $professional->name }}</h1>
        <p class="text-sm text-slate-500 mt-1">Foto e horários de atendimento deste profissional.</p>
    </div>

    <form wire:submit="save" class="space-y-4 max-w-lg">
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5 space-y-4">
            <div>
                <span class="text-sm text-slate-500 block mb-1.5">Nome</span>
                <input type="text" wire:model="name"
                       class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('name') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
            </div>

            <div class="pt-2 border-t border-slate-200">
                <span class="text-sm text-slate-500 block mb-2">Foto</span>
                <div class="flex items-center gap-4">
                    @if ($photo)
                        <img src="{{ $photo->temporaryUrl() }}" class="h-16 w-16 rounded-full object-cover ring-1 ring-slate-200">
                    @elseif ($currentPhotoUrl)
                        <img src="{{ $currentPhotoUrl }}" class="h-16 w-16 rounded-full object-cover ring-1 ring-slate-200">
                    @else
                        <div class="h-16 w-16 rounded-full bg-slate-50 ring-1 ring-slate-200 flex items-center justify-center text-slate-500 text-xs">Sem foto</div>
                    @endif
                    <div>
                        <input type="file" wire:model="photo" accept="image/png,image/jpeg,image/webp"
                               class="text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:text-slate-700">
                        <p class="text-xs text-slate-400 mt-1">JPG, PNG ou WEBP, até 8MB.</p>
                        <div wire:loading wire:target="photo" class="text-xs text-slate-500 mt-1">Enviando...</div>
                    </div>
                </div>
                @error('photo') <p class="text-sm text-red-600 mt-2">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5 space-y-3">
            <div>
                <span class="text-sm font-medium">Período de disponibilidade</span>
                <p class="text-xs text-slate-500 mt-0.5">Opcional. Em branco, os dias marcados abaixo se repetem toda semana, sem data pra parar. Preenchendo, eles só aparecem dentro desse período (ex.: só durante o processo seletivo de uma vaga).</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <span class="text-xs text-slate-500 block mb-1.5">De</span>
                    <input type="date" wire:model="availableFrom"
                           class="w-full rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                    @error('availableFrom') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <span class="text-xs text-slate-500 block mb-1.5">Até</span>
                    <input type="date" wire:model="availableUntil"
                           class="w-full rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                    @error('availableUntil') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-2 space-y-1">
            @foreach ($dayLabels as $day => $label)
                <div class="rounded-xl px-3 py-3 space-y-2 {{ ! $loop->last ? 'border-b border-slate-200' : '' }}">
                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-3 text-sm w-32 shrink-0">
                            <input type="checkbox" wire:model="schedule.{{ $day }}.enabled" class="rounded">
                            {{ $label }}
                        </label>

                        @if ($schedule[$day]['enabled'])
                            <div class="flex items-center gap-2 flex-1">
                                <input type="time" wire:model="schedule.{{ $day }}.open"
                                       class="rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                                <span class="text-slate-400 text-xs">até</span>
                                <input type="time" wire:model="schedule.{{ $day }}.close"
                                       class="rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                            </div>
                            @error("schedule.{$day}.close") <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @else
                            <span class="text-xs text-slate-400">Fechado</span>
                        @endif
                    </div>

                    @if ($schedule[$day]['enabled'])
                        <div class="pl-[8.75rem]">
                            <label class="flex items-center gap-2 text-xs text-slate-500">
                                <input type="checkbox" wire:model.live="schedule.{{ $day }}.hasBreak" class="rounded">
                                Tem intervalo de almoço
                            </label>

                            @if ($schedule[$day]['hasBreak'])
                                <div class="flex items-center gap-2 mt-1.5">
                                    <input type="time" wire:model="schedule.{{ $day }}.breakStart"
                                           class="rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                                    <span class="text-slate-400 text-xs">até</span>
                                    <input type="time" wire:model="schedule.{{ $day }}.breakEnd"
                                           class="rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                                </div>
                                @error("schedule.{$day}.breakEnd") <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="save,photo"
                    class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-[#188a5e] transition">
                <span wire:loading.remove wire:target="save">Salvar</span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
            <span x-data="{ shown: false }" x-on:saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-700">Salvo!</span>
        </div>
    </form>

    <div class="max-w-lg mt-6 rounded-2xl bg-white ring-1 ring-slate-200 p-5">
        <h2 class="text-sm font-semibold mb-1">Acesso ao painel</h2>
        <p class="text-xs text-slate-500 mb-4">Login próprio pra este profissional ver só a agenda do dia dele, sem acessar o resto da loja.</p>

        @if ($accessUser)
            <p class="text-sm text-slate-700 mb-4">Login ativo: <strong>{{ $accessUser->email }}</strong></p>

            <form wire:submit="resetAccessPassword" class="space-y-3">
                <div>
                    <span class="text-sm text-slate-500 block mb-1.5">Nova senha</span>
                    <input type="password" wire:model="accessPassword" placeholder="Mínimo 8 caracteres"
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('accessPassword') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="resetAccessPassword"
                        class="rounded-xl ring-1 ring-slate-200 px-4 py-2.5 text-sm hover:bg-slate-50 transition">
                    Redefinir senha
                </button>
            </form>
        @else
            <form wire:submit="createAccess" class="space-y-3">
                <div>
                    <span class="text-sm text-slate-500 block mb-1.5">E-mail de acesso</span>
                    <input type="email" wire:model="accessEmail"
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('accessEmail') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <span class="text-sm text-slate-500 block mb-1.5">Senha</span>
                    <input type="password" wire:model="accessPassword" placeholder="Mínimo 8 caracteres"
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('accessPassword') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="createAccess"
                        class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-[#188a5e] transition">
                    Criar acesso
                </button>
            </form>
        @endif

        <span x-data="{ shown: false }" x-on:access-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="block mt-3 text-sm text-emerald-700">Salvo!</span>
    </div>
</div>
