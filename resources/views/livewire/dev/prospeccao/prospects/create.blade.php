@php
    $input = 'w-full rounded-xl border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] ring-1 ring-neutral-200 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm';
    $label = 'mb-1.5 block text-[13px] font-semibold text-neutral-800';
@endphp
<div>
    <x-dev.header title="Novo prospect" subtitle="Um negócio pra abordar. Ele entra na fila do dia." :back="route('dev.prospeccao.prospects.index')" />

    <form wire:submit="save" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="min-w-0 space-y-4">
            <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                <div class="border-b border-neutral-100 px-5 py-4"><h2 class="text-[15px] font-bold">O negócio</h2></div>
                <div class="space-y-4 p-5">
                    <div>
                        <label class="{{ $label }}">Nome do negócio</label>
                        <input type="text" wire:model="nomeNegocio" placeholder="Salão Exemplo" class="{{ $input }}">
                        @error('nomeNegocio') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="{{ $label }}">Segmento</label>
                            <select wire:model="segmento" class="{{ $input }}">
                                @foreach (\App\Models\Prospect::segmentos() as $value => $segLabel)
                                    <option value="{{ $value }}">{{ $segLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $label }}">Cidade</label>
                            <input type="text" wire:model="cidade" class="{{ $input }}">
                        </div>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                <div class="border-b border-neutral-100 px-5 py-4"><h2 class="text-[15px] font-bold">Contato e Instagram</h2></div>
                <div class="space-y-4 p-5">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="{{ $label }}">WhatsApp</label>
                            <input type="text" inputmode="tel" wire:model="telefoneWhatsapp" placeholder="11987654321" class="{{ $input }}">
                            <p class="mt-1.5 text-xs text-neutral-400">Só números, com DDD (o 55 entra sozinho).</p>
                        </div>
                        <div>
                            <label class="{{ $label }}">Instagram</label>
                            <input type="text" wire:model="instagramHandle" placeholder="salaoexemplo" class="{{ $input }}">
                        </div>
                    </div>
                    <div>
                        <label class="{{ $label }}">Link da bio atual</label>
                        <input type="text" wire:model="linkBioAtual" placeholder="https://..." class="{{ $input }}">
                        @error('linkBioAtual') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        <label class="mt-2 flex items-center gap-2.5">
                            <input type="checkbox" wire:model="usaLinktree" class="rounded">
                            <span class="text-sm text-neutral-700">Usa Linktree ou similar</span>
                        </label>
                    </div>
                    <div>
                        <label class="{{ $label }}">Gancho</label>
                        <div class="flex overflow-hidden rounded-xl ring-1 ring-neutral-200 focus-within:ring-2 focus-within:ring-emerald-400/40">
                            <span class="flex items-center whitespace-nowrap border-r border-neutral-200 bg-amber-50 px-3 text-xs font-semibold text-amber-800">Reparei que...</span>
                            <input type="text" wire:model="gancho" placeholder="não tem link nenhum na bio" class="min-w-0 flex-1 border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] focus:bg-white focus:outline-none focus:ring-0 sm:text-sm">
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach (\App\Models\Prospect::sugestoesGancho() as $sugestao)
                                <button type="button" wire:click="$set('gancho', @js($sugestao))" class="rounded-full bg-neutral-50 px-3 py-1 text-left text-xs text-neutral-600 ring-1 ring-neutral-200 transition hover:bg-amber-50 hover:text-amber-800 hover:ring-amber-200">{{ $sugestao }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <aside class="lg:sticky lg:top-6 lg:self-start">
            <div class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <p class="text-[15px] font-bold">Dica</p>
                <p class="mt-1 text-[13px] leading-relaxed text-neutral-500">Um bom gancho é algo específico que você viu no perfil. É ele que faz a mensagem parecer pessoal, e não um disparo.</p>
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="mt-5 w-full rounded-xl bg-[#0d7a5f] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-110 disabled:opacity-60">Salvar prospect</button>
            </div>
        </aside>
    </form>
</div>
