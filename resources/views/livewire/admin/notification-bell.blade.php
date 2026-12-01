@php
    $kinds = [
        'order' => ['bg-emerald-50 text-emerald-600', 'M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z'],
        'appointment' => ['bg-sky-50 text-sky-600', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
        'confirmed' => ['bg-emerald-50 text-emerald-600', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        'cancelled' => ['bg-red-50 text-red-500', 'm9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        'payment' => ['bg-emerald-50 text-emerald-600', 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z'],
        'support' => ['bg-emerald-50 text-emerald-600', 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z'],
        'review' => ['bg-amber-50 text-amber-500', 'M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z'],
    ];
@endphp
<div wire:poll.30s="check" class="fixed right-3 top-2.5 z-40 lg:z-[60] lg:absolute lg:left-[13.1rem] lg:right-auto lg:top-[1.55rem]"
     x-data="{
        open: false,
        sound: (() => { try { return localStorage.getItem('lshubs-bell-sound') === '1' } catch (e) { return false } })(),
        toggleSound() { this.sound = ! this.sound; try { localStorage.setItem('lshubs-bell-sound', this.sound ? '1' : '0') } catch (e) {} if (this.sound) this.ding() },
        ding() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                [[880, 0], [1320, 0.16]].forEach(([f, t]) => {
                    const o = ctx.createOscillator(), g = ctx.createGain();
                    o.type = 'sine'; o.frequency.value = f; o.connect(g); g.connect(ctx.destination);
                    g.gain.setValueAtTime(0.0001, ctx.currentTime + t);
                    g.gain.exponentialRampToValueAtTime(0.25, ctx.currentTime + t + 0.02);
                    g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + t + 0.35);
                    o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + 0.4);
                });
            } catch (e) {}
        },
     }"
     x-on:admin-ding.window="if (sound) ding()"
     @keydown.escape.window="open = false" @click.outside="open = false">
    <button type="button" @click="open = ! open" aria-label="Avisos{{ $unread ? ' ('.$unread.' novos)' : '' }}"
            class="relative flex h-9 w-9 items-center justify-center rounded-xl text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900"
            :class="open && 'bg-neutral-100 text-neutral-900'">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
        @if ($unread)
            <span class="absolute -right-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-500 px-1 text-[10.5px] font-bold text-white ring-2 ring-white">{{ $unread > 9 ? '9+' : $unread }}</span>
        @endif
    </button>

    <div x-show="open" x-cloak x-transition.origin.top
         class="absolute right-0 top-11 w-[min(23rem,calc(100vw-1.5rem))] overflow-hidden rounded-2xl bg-white shadow-2xl shadow-neutral-900/15 ring-1 ring-neutral-200 lg:left-0 lg:right-auto">
        <div class="flex items-center justify-between gap-2 border-b border-neutral-100 px-4 py-3">
            <p class="text-sm font-semibold text-neutral-900">Avisos</p>
            <div class="flex items-center gap-1">
                <button type="button" @click="toggleSound()" class="flex items-center gap-1.5 rounded-lg px-2 py-1 text-[11.5px] font-semibold transition hover:bg-neutral-100"
                        :class="sound ? 'text-emerald-700' : 'text-neutral-400'" :title="sound ? 'Som ligado pra pedido e horário novo' : 'Som desligado'">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" /></svg>
                    <span x-text="sound ? 'Som ligado' : 'Som'"></span>
                </button>
                @if ($unread)
                    <button type="button" wire:click="markAllRead" class="rounded-lg px-2 py-1 text-[11.5px] font-semibold text-emerald-700 hover:bg-emerald-50">Marcar como lidos</button>
                @endif
            </div>
        </div>
        <div class="max-h-[60vh] overflow-y-auto">
            @forelse ($items as $n)
                <button type="button" wire:click="open({{ $n->id }})" wire:key="n-{{ $n->id }}"
                        @class(['flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-neutral-50', 'bg-emerald-50/40' => ! $n->read_at])>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ ($kinds[$n->type] ?? $kinds['confirmed'])[0] }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-[18px] w-[18px]"><path stroke-linecap="round" stroke-linejoin="round" d="{{ ($kinds[$n->type] ?? $kinds['confirmed'])[1] }}" /></svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[13px] font-semibold leading-snug text-neutral-900">{{ $n->title }}</span>
                        @if ($n->body)
                            <span class="mt-0.5 block text-xs leading-snug text-slate-500">{{ $n->body }}</span>
                        @endif
                        <span class="mt-1 block text-[11px] text-slate-400">{{ $n->created_at->gt(now()->subMinute()) ? 'agora há pouco' : $n->created_at->locale('pt_BR')->diffForHumans() }}</span>
                    </span>
                    @unless ($n->read_at)
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
                    @endunless
                </button>
            @empty
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-neutral-800">Nenhum aviso ainda</p>
                    <p class="mt-1 text-xs text-slate-500">Aqui aparecem pedidos novos, horários marcados ou desmarcados, pagamentos recebidos e avaliações.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
