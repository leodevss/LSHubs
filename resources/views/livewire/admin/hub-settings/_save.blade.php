{{--
    Barra de baixo de cada aba: o Léo (age no campo de texto que estiver
    selecionado -- data-leo no input) + o Salvar. Estado em edit.blade.php:
    leoField, leoName, leoAsk, leoText.
--}}
@php($leo = $leo ?? true)
<div class="sticky bottom-[5.5rem] lg:bottom-3 z-20 flex flex-col gap-2 sm:flex-row sm:items-end">
    @if ($leo)
        <div class="leo-dock min-w-0 flex-1 rounded-2xl bg-neutral-900 p-2 text-white shadow-2xl shadow-neutral-900/30">
            <div class="flex items-center gap-2">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-8 w-8 shrink-0 rounded-full ring-2 ring-white/10">

                {{-- Nenhum campo escolhido --}}
                <p x-show="!leoField" class="min-w-0 flex-1 truncate px-1 text-[13px] text-white/70">
                    Toque num texto e eu escrevo ou melhoro pra você.
                </p>

                {{-- Campo escolhido: ações rápidas --}}
                <div x-show="leoField && !leoAsk" x-cloak class="flex min-w-0 flex-1 items-center gap-1.5 overflow-x-auto" style="scrollbar-width: none;">
                    <span class="hidden sm:inline shrink-0 pl-1 pr-1 text-[12px] font-bold text-emerald-300" x-text="leoName"></span>
                    @foreach (['write' => 'Escrever', 'improve' => 'Melhorar', 'shorter' => 'Encurtar'] as $mode => $modeLabel)
                        <button type="button" @mousedown.prevent @click="$wire.leoWrite(leoField, '{{ $mode }}')"
                                wire:loading.attr="disabled" wire:target="leoWrite"
                                class="shrink-0 rounded-xl bg-white/10 px-3 py-1.5 text-[12.5px] font-bold hover:bg-white/20 transition disabled:opacity-40">{{ $modeLabel }}</button>
                    @endforeach
                    <button type="button" @mousedown.prevent @click="leoAsk = true; $nextTick(() => $el.closest('.leo-dock').querySelector('[data-leo-ask]').focus())"
                            class="shrink-0 rounded-xl bg-white/10 px-3 py-1.5 text-[12.5px] font-bold hover:bg-white/20 transition">Pedir…</button>
                </div>

                {{-- Pedido livre --}}
                <div x-show="leoField && leoAsk" x-cloak class="flex min-w-0 flex-1 items-center gap-1.5">
                    <input type="text" x-model="leoText" maxlength="200" data-leo-ask
                           @keydown.enter.prevent="if (leoText.trim()) $wire.leoWrite(leoField, 'custom', leoText)"
                           placeholder="Diga como quer (ex.: mais formal)"
                           class="min-w-0 flex-1 rounded-xl border-0 bg-white/10 px-3 py-1.5 text-[16px] sm:text-[13px] text-white placeholder:text-white/40 focus:ring-1 focus:ring-emerald-400">
                    <button type="button" @click="if (leoText.trim()) $wire.leoWrite(leoField, 'custom', leoText)" wire:loading.attr="disabled" wire:target="leoWrite"
                            class="shrink-0 rounded-xl bg-emerald-400 px-3 py-1.5 text-[12.5px] font-bold text-emerald-950 hover:bg-emerald-300 transition disabled:opacity-40">Enviar</button>
                    <button type="button" @click="leoAsk = false" aria-label="Voltar" class="shrink-0 rounded-lg p-1.5 text-white/50 hover:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <span wire:loading wire:target="leoWrite" class="shrink-0 pr-2 text-[12px] font-semibold text-emerald-300">Escrevendo…</span>
            </div>
            @if ($leoError)
                <p class="px-2 pb-1 pt-1.5 text-[12px] text-red-300">{{ $leoError }}</p>
            @endif
        </div>
    @else
        <div class="flex-1"></div>
    @endif

    <button type="submit" wire:loading.attr="disabled" wire:target="{{ $target }}"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-[#1f9e6b] px-6 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-900/20 hover:bg-[#188a5e] transition disabled:opacity-60">
        <span wire:loading.remove wire:target="{{ $target }}">Salvar alterações</span>
        <span wire:loading wire:target="{{ $target }}">Salvando...</span>
    </button>
</div>
