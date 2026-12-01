<div>
    <x-dev.header title="Importar prospects" subtitle="Suba uma planilha em CSV e eles entram na lista de uma vez." :back="route('dev.prospeccao.prospects.index')" />

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <form wire:submit="importar" class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
            <div class="p-5">
                <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-neutral-200 bg-neutral-50 px-6 py-10 text-center transition hover:border-emerald-300 hover:bg-emerald-50/40">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-emerald-600 shadow-sm ring-1 ring-neutral-200">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                    </span>
                    @if ($arquivo)
                        <span class="text-sm font-semibold text-emerald-700">{{ $arquivo->getClientOriginalName() }}</span>
                        <span class="text-xs text-neutral-500">Toque pra trocar</span>
                    @else
                        <span class="text-sm font-semibold text-neutral-800">Escolher arquivo CSV</span>
                        <span class="text-xs text-neutral-500">.csv ou .txt</span>
                    @endif
                    <input type="file" wire:model="arquivo" accept=".csv,.txt" class="sr-only">
                </label>
                <p wire:loading wire:target="arquivo" class="mt-2 text-center text-xs text-neutral-500">Carregando arquivo...</p>
                @error('arquivo') <p class="mt-2 text-center text-xs text-red-600">{{ $message }}</p> @enderror

                @if (! is_null($importados))
                    <div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">
                        {{ $importados }} prospect(s) importado(s)@if ($ignorados) · {{ $ignorados }} linha(s) ignorada(s) (sem nome) @endif.
                        <a href="{{ route('dev.prospeccao.prospects.index') }}" class="ml-1 font-semibold underline hover:no-underline">Ver lista</a>
                    </div>
                @endif
            </div>
            <div class="border-t border-neutral-100 bg-neutral-50/70 px-5 py-3.5">
                <button type="submit" wire:loading.attr="disabled" wire:target="importar,arquivo" class="rounded-xl bg-[#0d7a5f] px-5 py-2.5 text-sm font-semibold text-white transition hover:brightness-110 disabled:opacity-60">
                    <span wire:loading.remove wire:target="importar">Importar</span>
                    <span wire:loading wire:target="importar">Importando...</span>
                </button>
            </div>
        </form>

        <aside class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
            <p class="text-[15px] font-bold">Formato do arquivo</p>
            <p class="mt-1 text-[13px] text-neutral-500">A primeira linha é o cabeçalho, com estas colunas:</p>
            <div class="mt-3 overflow-x-auto rounded-xl bg-neutral-900 p-3 font-mono text-[12px] leading-relaxed text-emerald-300">nome,telefone,instagram,cidade,segmento<br><span class="text-neutral-400">Salão Bela,11987654321,salaobela,Campinas,salao</span></div>
            <ul class="mt-3 space-y-1.5 text-[13px] text-neutral-600">
                <li>• Só <b>nome</b> é obrigatório.</li>
                <li>• Segmento desconhecido vira "Outro".</li>
            </ul>
        </aside>
    </div>
</div>
