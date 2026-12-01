{{-- Formulário de template (criar e editar), com prévia de como a mensagem chega no WhatsApp. --}}
@php
    $input = 'w-full rounded-xl border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] ring-1 ring-neutral-200 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm';
    $label = 'mb-1.5 block text-[13px] font-semibold text-neutral-800';
@endphp
<form wire:submit="save" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_340px]"
      x-data="{
        corpo: $wire.entangle('corpo'),
        comGancho: true,
        preview() {
            const o = String.fromCharCode(123, 123), c = String.fromCharCode(125, 125);
            const ex = { nome: 'Salão Bela', gancho: 'não tem nenhum link na bio, só a descrição', cidade: 'Campinas', saudacao: 'Boa tarde' };
            let t = this.corpo || '';
            t = t.split(o + '#gancho' + c).map((p, i) => { if (i === 0) return p; const [dentro, ...resto] = p.split(o + '/gancho' + c); return (this.comGancho ? dentro : '') + resto.join(o + '/gancho' + c); }).join('');
            t = t.split(o + '^gancho' + c).map((p, i) => { if (i === 0) return p; const [dentro, ...resto] = p.split(o + '/gancho' + c); return (this.comGancho ? '' : dentro) + resto.join(o + '/gancho' + c); }).join('');
            for (const k in ex) t = t.split(o + k + c).join(k === 'gancho' && ! this.comGancho ? '' : ex[k]);
            return t;
        },
      }">
    <div class="min-w-0 space-y-4">
        <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
            <div class="space-y-4 p-5">
                <div>
                    <label class="{{ $label }}">Título</label>
                    <input type="text" wire:model="titulo" placeholder="Primeira abordagem - salão" class="{{ $input }}">
                    @error('titulo') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-3 sm:grid-cols-[1fr_1fr_110px]">
                    <div>
                        <label class="{{ $label }}">Tipo</label>
                        <select wire:model="tipo" class="{{ $input }}">
                            @foreach (\App\Models\MessageTemplate::tipos() as $value => $tipoLabel)
                                <option value="{{ $value }}">{{ $tipoLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}">Segmento</label>
                        <select wire:model="segmento" class="{{ $input }}">
                            <option value="">Todos os segmentos</option>
                            @foreach (\App\Models\Prospect::segmentos() as $value => $segLabel)
                                <option value="{{ $value }}">{{ $segLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}">Passo</label>
                        <input type="number" min="1" max="20" wire:model="ordem" class="{{ $input }}">
                    </div>
                </div>
                <p class="-mt-1 text-xs text-neutral-400">Passo: quando o segmento tem mais de uma mensagem de abordagem, a Fila mostra na ordem (1 = primeira, 2 = depois que responder...). Deixe 1 se for única.</p>
                <div>
                    <label class="{{ $label }}">Mensagem</label>
                    <textarea x-model="corpo" rows="8" placeholder="Oi, @{{nome}}! Reparei que @{{gancho}}..." class="{{ $input }}"></textarea>
                    @error('corpo') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach (['nome', 'gancho', 'cidade', 'saudacao'] as $var)
                            <button type="button" @click="corpo = (corpo || '') + String.fromCharCode(123, 123) + '{{ $var }}' + String.fromCharCode(125, 125)" class="rounded-full bg-neutral-50 px-3 py-1 font-mono text-xs text-neutral-600 ring-1 ring-neutral-200 transition hover:bg-emerald-50 hover:text-emerald-700 hover:ring-emerald-200">+ {!! '&#123;&#123;'.e($var).'&#125;&#125;' !!}</button>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
        <details class="rounded-2xl bg-white px-5 py-4 text-[13px] text-neutral-600 ring-1 ring-neutral-200">
            <summary class="cursor-pointer font-semibold text-neutral-800">E se o prospect não tiver gancho?</summary>
            <p class="mt-2 leading-relaxed">@{{gancho}} sozinho vira um buraco na frase. Use <code class="rounded bg-neutral-100 px-1">@{{#gancho}}Reparei que @{{gancho}}.@{{/gancho}}</code> pra só aparecer quando tiver gancho, e <code class="rounded bg-neutral-100 px-1">@{{^gancho}}sua frase alternativa@{{/gancho}}</code> pra só aparecer quando NÃO tiver. @{{saudacao}} vira Bom dia, Boa tarde ou Boa noite conforme o horário.</p>
        </details>
    </div>

    <aside class="space-y-3 lg:sticky lg:top-6 lg:self-start">
        <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
            <div class="flex items-center justify-between border-b border-neutral-100 px-4 py-3">
                <p class="text-[13px] font-bold">Prévia</p>
                <label class="flex items-center gap-1.5 text-xs text-neutral-500"><input type="checkbox" x-model="comGancho" class="rounded"> com gancho</label>
            </div>
            <div class="p-3" style="background-color: #efeae2;">
                <div class="ml-auto max-w-[92%] whitespace-pre-line rounded-xl rounded-tr-sm bg-[#d9fdd3] px-3 py-2 text-[13px] leading-relaxed text-neutral-800 shadow-sm" x-text="preview() || 'Sua mensagem aparece aqui...'"></div>
            </div>
            <p class="px-4 py-2.5 text-[11px] text-neutral-400">Exemplo com Salão Bela, de Campinas.</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="flex-1 rounded-xl bg-[#0d7a5f] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-110 disabled:opacity-60">{{ $submitLabel }}</button>
            <span x-data="{ shown: false }" x-on:template-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm font-semibold text-emerald-700">Salvo!</span>
        </div>
    </aside>
</form>
