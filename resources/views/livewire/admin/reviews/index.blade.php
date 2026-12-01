@php
    $card = 'rounded-3xl bg-white ring-1 ring-neutral-200/70 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]';
    $input = 'w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 px-3.5 py-2.5 text-[16px] sm:text-sm focus:bg-white focus:ring-2 focus:ring-emerald-400/40 focus:outline-none transition';
    $starPath = 'M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z';
    $askText = 'Oi! Obrigado pela preferência. Pode avaliar nosso atendimento? Leva 30 segundos'
        .($reward !== '' ? ' e você ganha '.mb_strtolower(mb_substr($reward, 0, 1)).mb_substr($reward, 1) : '').': '.$shareUrl;
@endphp
<div class="mx-auto max-w-4xl" x-data="{ toast: false, copied: false }" x-on:saved.window="toast = true; setTimeout(() => toast = false, 2000)">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-neutral-400">Hub Digital</p>
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Avaliações</h1>
            <p class="mt-1 text-sm text-neutral-500">Seus clientes avaliam no Hub, ganham um presente e as avaliações viram prova pra quem chega.</p>
        </div>
        <label class="flex cursor-pointer items-center gap-3 rounded-2xl bg-white px-4 py-2.5 ring-1 ring-neutral-200">
            <span class="text-sm font-bold text-neutral-800">{{ $enabled ? 'Ligado no Hub' : 'Desligado' }}</span>
            <input type="checkbox" wire:model.live="enabled" class="peer sr-only">
            <span class="relative inline-flex h-6 w-11 shrink-0 rounded-full bg-neutral-300 transition peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-[1.375rem]"></span>
        </label>
    </div>

    {{-- Números --}}
    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([
            ['Nota média', $stats['average'] ? number_format($stats['average'], 1, ',', '').' ★' : '—'],
            ['Avaliações', $stats['total']],
            ['Esperando você', $stats['pending']],
            ['Cupons usados', $stats['couponsUsed']],
        ] as [$label, $value])
            <div class="{{ $card }} px-4 py-3.5">
                <p class="text-[12px] font-bold text-neutral-500">{{ $label }}</p>
                <p class="mt-0.5 text-[22px] font-extrabold tracking-tight text-neutral-900">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-4 min-w-0">
            {{-- Validar cupom --}}
            <section class="{{ $card }} p-5">
                <h2 class="text-[16px] font-extrabold text-neutral-900">Cliente chegou com um cupom?</h2>
                <p class="text-[13px] text-neutral-500">Digite o código pra conferir e dar baixa.</p>
                <input type="text" wire:model.live.debounce.400ms="couponSearch" placeholder="VALEU-7K2F" class="{{ $input }} mt-3 font-mono uppercase tracking-wider">
                @if ($couponSearch !== '')
                    @if ($found)
                        @php($cs = $found->couponStatus())
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl px-4 py-3 {{ $cs === 'valido' ? 'bg-emerald-50 ring-1 ring-emerald-200' : 'bg-neutral-50 ring-1 ring-neutral-200' }}">
                            <div class="text-sm">
                                <p class="font-extrabold {{ $cs === 'valido' ? 'text-emerald-800' : 'text-neutral-700' }}">
                                    {{ ['valido' => 'Cupom válido', 'usado' => 'Já foi usado em '.optional($found->coupon_used_at)->format('d/m/Y'), 'vencido' => 'Cupom vencido em '.optional($found->coupon_expires_at)->format('d/m/Y')][$cs] }}
                                </p>
                                <p class="text-neutral-600">{{ $found->name }} · {{ $tenant->review_reward ?: 'presente' }}</p>
                            </div>
                            @if ($cs === 'valido')
                                <button type="button" wire:click="markCouponUsed({{ $found->id }})" class="rounded-xl bg-[#1f9e6b] px-4 py-2 text-sm font-bold text-white hover:bg-[#188a5e]">Dar baixa (usado)</button>
                            @endif
                        </div>
                    @else
                        <p class="mt-3 text-sm font-semibold text-neutral-500">Nenhum cupom com esse código.</p>
                    @endif
                @endif
            </section>

            {{-- Lista --}}
            <section class="{{ $card }} overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-5">
                    <h2 class="text-[16px] font-extrabold text-neutral-900">O que disseram</h2>
                    <div class="flex rounded-xl bg-neutral-100 p-1 text-[12.5px] font-bold">
                        @foreach (['todas' => 'Todas', 'pendentes' => 'Esperando', 'publicadas' => 'No Hub', 'ocultas' => 'Ocultas'] as $key => $label)
                            <button type="button" wire:click="$set('filter', '{{ $key }}')" class="rounded-lg px-3 py-1.5 transition {{ $filter === $key ? 'bg-white text-neutral-900 shadow-sm' : 'text-neutral-500' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="mt-3 divide-y divide-neutral-100">
                    @forelse ($reviews as $r)
                        <article class="px-5 py-4" wire:key="adm-rv-{{ $r->id }}">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span class="flex">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="{{ $s <= $r->rating ? '#f5b301' : 'none' }}" stroke="#f5b301" stroke-width="1.5"><path stroke-linejoin="round" d="{{ $starPath }}" /></svg>
                                    @endfor
                                </span>
                                <span class="text-sm font-extrabold text-neutral-900">{{ $r->name }}</span>
                                <a href="https://wa.me/{{ strlen($r->phone) <= 11 ? '55'.$r->phone : $r->phone }}" target="_blank" rel="noopener" class="text-[12.5px] font-semibold text-emerald-700 hover:underline">WhatsApp</a>
                                <span class="text-[12px] text-neutral-400">{{ $r->created_at->format('d/m/Y H:i') }}{{ $r->source === 'chat' ? ' · pelo Léo' : ($r->source === 'link' ? ' · pelo link' : '') }}</span>
                                <span class="ml-auto rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ ['approved' => 'bg-emerald-50 text-emerald-700', 'pending' => 'bg-amber-50 text-amber-700', 'hidden' => 'bg-neutral-100 text-neutral-500'][$r->status] ?? '' }}">
                                    {{ ['approved' => 'No Hub', 'pending' => 'Esperando', 'hidden' => 'Oculta'][$r->status] ?? $r->status }}
                                </span>
                            </div>
                            @if ($r->comment)
                                <p class="mt-2 text-[14px] leading-relaxed text-neutral-700">{{ $r->comment }}</p>
                            @endif
                            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[12.5px] font-bold">
                                @if ($r->status !== 'approved')
                                    <button type="button" wire:click="setStatus({{ $r->id }}, 'approved')" class="text-emerald-700 hover:text-emerald-900">Publicar no Hub</button>
                                @endif
                                @if ($r->status !== 'hidden')
                                    <button type="button" wire:click="setStatus({{ $r->id }}, 'hidden')" class="text-neutral-500 hover:text-neutral-800">Ocultar</button>
                                @endif
                                @if ($r->coupon_code)
                                    @php($cs = $r->couponStatus())
                                    <span class="font-mono text-neutral-500">{{ $r->coupon_code }}</span>
                                    @if ($cs === 'valido')
                                        <button type="button" wire:click="markCouponUsed({{ $r->id }})" class="text-neutral-700 hover:text-neutral-900">Dar baixa no cupom</button>
                                    @elseif ($cs === 'usado')
                                        <span class="text-neutral-400">cupom usado</span>
                                        <button type="button" wire:click="undoCouponUsed({{ $r->id }})" class="text-neutral-400 hover:text-neutral-700">desfazer</button>
                                    @else
                                        <span class="text-neutral-400">cupom vencido</span>
                                    @endif
                                @endif
                                <button type="button" wire:click="delete({{ $r->id }})" wire:confirm="Excluir essa avaliação?" class="ml-auto text-neutral-400 hover:text-red-600">Excluir</button>
                            </div>
                        </article>
                    @empty
                        <div class="px-6 py-12 text-center">
                            <p class="text-sm font-bold text-neutral-700">Nenhuma avaliação {{ $filter === 'todas' ? 'ainda' : 'aqui' }}.</p>
                            <p class="mt-1 text-[13px] text-neutral-500">Mande o link ao lado pros seus clientes depois de um atendimento.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="space-y-4">
            {{-- Pedir avaliação --}}
            <section class="rounded-3xl bg-neutral-900 p-5 text-white">
                <h2 class="text-[16px] font-extrabold">Pedir avaliação</h2>
                <p class="mt-1 text-[13px] text-white/60">Mande pro cliente logo depois do atendimento. O link abre a avaliação direto no seu Hub.</p>
                <div class="mt-3 truncate rounded-xl bg-white/10 px-3 py-2 font-mono text-[12px] text-emerald-200">{{ $shareUrl }}</div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button type="button" @click="navigator.clipboard.writeText(@js($shareUrl)); copied = true; setTimeout(() => copied = false, 1800)" class="rounded-xl bg-white/10 py-2.5 text-[13px] font-bold hover:bg-white/20" x-text="copied ? 'Copiado!' : 'Copiar link'"></button>
                    <a href="https://wa.me/?text={{ rawurlencode($askText) }}" target="_blank" rel="noopener" class="rounded-xl bg-emerald-500 py-2.5 text-center text-[13px] font-bold text-emerald-950 hover:bg-emerald-400">Mandar no WhatsApp</a>
                </div>
            </section>

            {{-- Configuração --}}
            <form wire:submit="saveSettings" class="{{ $card }} space-y-4 p-5">
                <h2 class="text-[16px] font-extrabold text-neutral-900">Presente por avaliar</h2>
                <div>
                    <input type="text" wire:model="reward" maxlength="80" placeholder="Ex.: 10% de desconto na próxima compra" class="{{ $input }}">
                    @error('reward') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach (['10% de desconto na próxima compra', 'R$ 20 de desconto no próximo serviço', 'Limpeza de filtro grátis', 'Frete grátis na próxima compra'] as $idea)
                            <button type="button" wire:click="$set('reward', @js($idea))" class="rounded-full bg-neutral-100 px-2.5 py-1 text-[11.5px] font-semibold text-neutral-600 hover:bg-emerald-50 hover:text-emerald-800">{{ $idea }}</button>
                        @endforeach
                    </div>
                    <p class="mt-2 text-[12px] text-neutral-500">Deixe em branco pra pedir avaliação sem presente.</p>
                </div>
                <div class="flex items-center gap-3">
                    <label class="text-sm font-bold text-neutral-700">Cupom vale por</label>
                    <input type="number" wire:model="rewardDays" min="1" max="365" class="{{ $input }} !w-20 text-center">
                    <span class="text-sm text-neutral-500">dias</span>
                </div>
                <label class="flex cursor-pointer items-start justify-between gap-3">
                    <span>
                        <span class="block text-sm font-bold text-neutral-800">Publicar no Hub na hora</span>
                        <span class="block text-[12px] text-neutral-500">Desligado: você aprova cada uma antes de aparecer.</span>
                    </span>
                    <input type="checkbox" wire:model="autoPublish" class="peer sr-only">
                    <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 rounded-full bg-neutral-300 transition peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-[1.375rem]"></span>
                </label>
                <button type="submit" class="w-full rounded-2xl bg-[#1f9e6b] py-3 text-sm font-bold text-white hover:bg-[#188a5e]">Salvar</button>
                <p class="text-[11.5px] leading-relaxed text-neutral-400">O presente vale pra qualquer nota, boa ou ruim. Não use pra pedir avaliação no Google: lá é proibido dar vantagem em troca.</p>
            </form>
        </div>
    </div>

    <div x-show="toast" x-cloak x-transition class="fixed bottom-24 lg:bottom-6 left-1/2 z-[60] -translate-x-1/2 rounded-full bg-neutral-900 px-4 py-2.5 text-sm font-bold text-white shadow-xl">Salvo!</div>
</div>
