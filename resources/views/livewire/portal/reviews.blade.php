@php
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $bg = $theme['background'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 11%, transparent);";
    $soft = "color: color-mix(in srgb, {$fg} 62%, transparent);";
    $primary = "background-color: {$btn}; color: {$theme['text']};";
    $field = "background-color: color-mix(in srgb, {$fg} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 16%, transparent); color: {$fg}; --tw-ring-color: {$btn};";
    $starPath = 'M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z';
    $moods = [1 => 'Poxa, o que aconteceu?', 2 => 'Podia ser melhor', 3 => 'Foi ok', 4 => 'Muito bom!', 5 => 'Excelente!'];
    $wa = preg_replace('/\D/', '', (string) $tenant->whatsapp_sender_number);
@endphp
<div>
    @if ($enabled)
        {{-- Vitrine: nota média + o que os clientes dizem --}}
        @if ($count > 0)
            <section class="mt-10">
                <div class="flex items-end justify-between gap-3 {{ $pad }}">
                    <div>
                        <p class="text-[10.5px] font-extrabold uppercase tracking-[0.14em]" style="color: {{ $btn }};">Avaliações</p>
                        <div class="mt-1.5 flex items-center gap-2">
                            <span class="text-[30px] font-extrabold leading-none" style="{{ $display }}">{{ number_format($average, 1, ',', '') }}</span>
                            <span class="flex">
                                @for ($s = 1; $s <= 5; $s++)
                                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="{{ $s <= round($average) ? '#f5b301' : 'none' }}" stroke="#f5b301" stroke-width="1.5"><path stroke-linejoin="round" d="{{ $starPath }}" /></svg>
                                @endfor
                            </span>
                        </div>
                        <p class="mt-1 text-[12.5px] font-medium" style="{{ $soft }}">{{ $count }} {{ $count === 1 ? 'avaliação' : 'avaliações' }} de clientes</p>
                    </div>
                </div>

                @if ($reviews->isNotEmpty())
                    <div class="mt-4 flex snap-x gap-3 overflow-x-auto pb-2 {{ str_contains($pad, 'px-7') ? $pad : '-mx-6 px-6' }}" style="scrollbar-width: none; scroll-padding-left: {{ str_contains($pad, 'px-7') ? '1.75rem' : '1.5rem' }};">
                        @foreach ($reviews as $r)
                            <figure class="w-[260px] shrink-0 snap-start rounded-3xl p-4" style="{{ $glass }}" wire:key="rv-{{ $r->id }}">
                                <div class="flex">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="{{ $s <= $r->rating ? '#f5b301' : 'none' }}" stroke="#f5b301" stroke-width="1.5"><path stroke-linejoin="round" d="{{ $starPath }}" /></svg>
                                    @endfor
                                </div>
                                <blockquote class="mt-2.5 line-clamp-5 text-[14px] leading-relaxed">“{{ $r->comment }}”</blockquote>
                                <figcaption class="mt-3 flex items-center gap-2 text-[12.5px] font-bold">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full text-[11px] font-extrabold" style="{{ $primary }}">{{ mb_strtoupper(mb_substr($r->name, 0, 1)) }}</span>
                                    {{ $r->publicName() }}
                                    <span class="font-medium" style="{{ $soft }}">· {{ $r->created_at->locale('pt_BR')->diffForHumans(short: false) }}</span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Convite --}}
        <section class="mt-6 {{ $pad }}">
            <div class="rounded-3xl p-5" style="{{ $glass }}">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl" style="{{ $primary }}">
                        @if ($reward !== '')
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.25v8.25a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5v-8.25M12 4.875A2.625 2.625 0 1 0 9.375 7.5H12m0-2.625V7.5m0-2.625A2.625 2.625 0 1 1 14.625 7.5H12m0 0V21m-8.625-9.75h18c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125h-18c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" /></svg>
                        @else
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor"><path d="{{ $starPath }}" /></svg>
                        @endif
                    </span>
                    <div class="min-w-0">
                        <p class="text-[16px] font-extrabold leading-tight" style="{{ $display }}">{{ $reward !== '' ? 'Avalie e ganhe' : 'Como foi com a gente?' }}</p>
                        <p class="mt-0.5 text-[13.5px] font-medium leading-snug" style="{{ $soft }}">
                            {{ $reward !== '' ? $reward.' por avaliar. Leva 30 segundos.' : 'Sua opinião ajuda a gente a melhorar.' }}
                        </p>
                    </div>
                </div>
                <div class="mt-4 flex justify-between gap-1">
                    @for ($s = 1; $s <= 5; $s++)
                        <button type="button" wire:click="start({{ $s }})" aria-label="{{ $s }} {{ $s === 1 ? 'estrela' : 'estrelas' }}"
                                class="flex h-12 flex-1 items-center justify-center rounded-2xl transition hover:scale-105 active:scale-95" style="{{ $glass }}">
                            <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="#f5b301" stroke-width="1.6"><path stroke-linejoin="round" d="{{ $starPath }}" /></svg>
                        </button>
                    @endfor
                </div>
            </div>
        </section>

        {{-- Janela de avaliação --}}
        @if ($open)
            {{-- Teleportada pro <body>: dentro do Hub, colunas "grudadas" (sticky) e animações
                 criam camadas próprias e a janela ficava por baixo do resto da página. --}}
            @teleport('body')
            <div class="fixed inset-0 z-[70] flex items-end justify-center sm:items-center sm:p-6" style="background-color: rgba(0,0,0,0.6);"
                 x-data="{ init() { document.documentElement.style.overflow = 'hidden' }, destroy() { document.documentElement.style.overflow = '' } }"
                 x-on:keydown.escape.window="$wire.close()"
                 wire:click.self="close">
                <div class="ardesk-fade-up relative flex max-h-[94dvh] w-full max-w-md flex-col overflow-hidden rounded-t-[30px] sm:rounded-[30px]"
                     style="background-color: {{ $bg }}; color: {{ $fg }}; box-shadow: 0 40px 100px -30px rgba(0,0,0,0.7);">
                    <button type="button" wire:click="close" x-on:click="document.documentElement.style.overflow = ''" aria-label="Fechar"
                            class="absolute right-4 top-4 z-10 flex h-9 w-9 items-center justify-center rounded-full" style="{{ $glass }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>

                    @if ($step === 'done' && $done)
                        {{-- Obrigado + cupom --}}
                        <div class="overflow-y-auto px-6 pb-6 pt-8 text-center" style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom));">
                            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full" style="{{ $primary }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-8 w-8"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                            </span>
                            <h2 class="mt-4 text-[26px] font-extrabold leading-tight" style="{{ $display }}">Obrigado, {{ strtok(trim($done->name), ' ') }}!</h2>
                            <p class="mt-1.5 text-[14.5px] font-medium" style="{{ $soft }}">
                                {{ $done->rating >= 4 ? 'Ficamos muito felizes com a sua avaliação.' : 'Valeu pela sinceridade. A gente vai usar isso pra melhorar.' }}
                            </p>

                            @if ($done->coupon_code)
                                <div class="relative mt-6 overflow-hidden rounded-3xl p-5 text-left" style="background: linear-gradient(135deg, {{ $btn }} 0%, color-mix(in srgb, {{ $btn }} 65%, #000) 100%); color: {{ $theme['text'] }};"
                                     x-data="{ copied: false }">
                                    <span class="absolute -left-3 top-1/2 h-6 w-6 -translate-y-1/2 rounded-full" style="background-color: {{ $bg }};"></span>
                                    <span class="absolute -right-3 top-1/2 h-6 w-6 -translate-y-1/2 rounded-full" style="background-color: {{ $bg }};"></span>
                                    <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] opacity-75">Seu presente</p>
                                    <p class="mt-1 text-[22px] font-extrabold leading-tight" style="{{ $display }}">{{ $reward }}</p>
                                    <div class="mt-4 flex items-center justify-between gap-3 rounded-2xl border-2 border-dashed border-white/40 px-4 py-3">
                                        <span class="font-mono text-[22px] font-extrabold tracking-[0.12em]">{{ $done->coupon_code }}</span>
                                        <button type="button" @click="navigator.clipboard && navigator.clipboard.writeText(@js($done->coupon_code)); copied = true; setTimeout(() => copied = false, 1800)"
                                                class="shrink-0 rounded-xl bg-white/20 px-3 py-1.5 text-[12.5px] font-bold" x-text="copied ? 'Copiado!' : 'Copiar'"></button>
                                    </div>
                                    <p class="mt-2.5 text-[12px] font-semibold opacity-80">Válido até {{ $done->coupon_expires_at->format('d/m/Y') }} · use uma vez</p>
                                </div>
                                @if ($wa)
                                    <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Olá! Avaliei vocês no site e ganhei: '.$reward.'. Meu cupom: '.$done->coupon_code) }}" target="_blank" rel="noopener"
                                       class="ardesk-shine mt-4 flex h-12 w-full items-center justify-center gap-2 rounded-2xl text-[15px] font-extrabold transition hover:brightness-110" style="{{ $primary }}">
                                        @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-4 w-4'])
                                        Usar meu cupom agora
                                    </a>
                                    <p class="mt-2 text-[12px] font-medium" style="{{ $soft }}">Também mandamos o cupom no seu WhatsApp.</p>
                                @endif
                            @endif

                            <button type="button" wire:click="close" x-on:click="document.documentElement.style.overflow = ''" class="mt-3 h-11 w-full rounded-2xl text-[14px] font-bold" style="{{ $glass }}">Voltar</button>
                        </div>
                    @else
                        {{-- Formulário --}}
                        <form wire:submit="submit" class="overflow-y-auto px-6 pb-6 pt-8" style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom));">
                            <p class="text-[11px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">{{ $tenant->name }}</p>
                            <h2 class="mt-1 pr-10 text-[24px] font-extrabold leading-tight" style="{{ $display }}">Como foi sua experiência?</h2>

                            <div class="mt-5 flex justify-between gap-1.5" x-data="{ hover: 0 }">
                                @for ($s = 1; $s <= 5; $s++)
                                    <button type="button" wire:click="$set('rating', {{ $s }})" @mouseenter="hover = {{ $s }}" @mouseleave="hover = 0"
                                            aria-label="{{ $s }} {{ $s === 1 ? 'estrela' : 'estrelas' }}" class="flex flex-1 items-center justify-center py-1 transition active:scale-90">
                                        <svg viewBox="0 0 24 24" class="h-11 w-11 transition" stroke="#f5b301" stroke-width="1.4"
                                             :fill="(hover || {{ $rating }}) >= {{ $s }} ? '#f5b301' : 'none'"
                                             fill="{{ $rating >= $s ? '#f5b301' : 'none' }}"><path stroke-linejoin="round" d="{{ $starPath }}" /></svg>
                                    </button>
                                @endfor
                            </div>
                            <p class="mt-1 h-5 text-center text-[14px] font-bold" style="color: {{ $btn }};">{{ $moods[$rating] ?? '' }}</p>
                            @error('rating') <p class="text-center text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror

                            <div class="mt-3 space-y-3">
                                <div>
                                    <textarea wire:model="comment" rows="3" maxlength="600"
                                              placeholder="{{ $rating && $rating <= 3 ? 'O que a gente pode melhorar?' : 'Conte o que você mais gostou (opcional)' }}"
                                              class="w-full rounded-2xl px-4 py-3 text-[16px] leading-relaxed placeholder:opacity-45 focus:outline-none focus:ring-2" style="{{ $field }}"></textarea>
                                    @error('comment') <p class="mt-1 text-[12.5px] font-semibold text-red-500">{{ $message }}</p> @enderror
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <input type="text" wire:model="name" placeholder="Seu nome" autocomplete="name" class="h-12 w-full rounded-2xl px-4 text-[16px] font-semibold placeholder:font-medium placeholder:opacity-45 focus:outline-none focus:ring-2" style="{{ $field }}">
                                        @error('name') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <input type="text" inputmode="numeric" x-mask="(99) 99999-9999" wire:model="phone" placeholder="WhatsApp" autocomplete="tel" class="h-12 w-full rounded-2xl px-4 text-[16px] font-semibold placeholder:font-medium placeholder:opacity-45 focus:outline-none focus:ring-2" style="{{ $field }}">
                                        @error('phone') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>

                            <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="ardesk-shine mt-5 flex h-[3.25rem] w-full items-center justify-center rounded-2xl text-[16px] font-extrabold transition hover:brightness-110 disabled:opacity-60" style="{{ $primary }}">
                                <span wire:loading.remove wire:target="submit">{{ $reward !== '' ? 'Enviar e pegar meu presente' : 'Enviar avaliação' }}</span>
                                <span wire:loading wire:target="submit">Enviando...</span>
                            </button>
                            <p class="mt-3 text-center text-[11.5px] leading-relaxed" style="{{ $soft }}">
                                @if ($reward !== '')
                                    Você ganha {{ mb_strtolower(mb_substr($reward, 0, 1)).mb_substr($reward, 1) }} com qualquer nota, boa ou ruim.
                                @endif
                                Sua avaliação pode aparecer aqui com seu primeiro nome. O WhatsApp não aparece pra ninguém.
                            </p>
                        </form>
                    @endif
                </div>
            </div>
            @endteleport
        @endif
    @endif
</div>
