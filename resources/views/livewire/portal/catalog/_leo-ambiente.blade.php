{{--
    "Peça ao Léo": perguntas rápidas sobre o ambiente (tipo, tamanho, sol,
    pessoas, aparelhos) -> cálculo de BTUs -> aparelhos do próprio catálogo
    que servem. Tudo no navegador: instantâneo, sem gastar a IA, e a conta é
    sempre a mesma (600 BTU/m², 800 com sol da tarde, +600 por pessoa a
    partir da 3ª e por aparelho que esquenta).
--}}
<div wire:ignore x-data="leoAmbiente" class="mt-5">
    <script type="application/json" data-leo-products>@json($climateProducts)</script>
    <script type="application/json" data-leo-config>@json(['whatsapp' => $waNumber, 'store' => $tenantNow->name])</script>

    {{-- Chamada na vitrine --}}
    <button type="button" @click="resume()" class="ardesk-fade-up group flex w-full items-center gap-4 overflow-hidden rounded-3xl p-4 text-left transition hover:scale-[1.01] sm:p-5"
            style="background: linear-gradient(135deg, {{ $btn }} 0%, color-mix(in srgb, {{ $btn }} 70%, #000) 100%); color: {{ $theme['text'] }}; animation-delay: 220ms;">
        <span class="relative shrink-0">
            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-14 w-14 rounded-full ring-2 ring-white/30">
            <span class="absolute bottom-0 right-0 h-3.5 w-3.5 rounded-full bg-emerald-400 ring-2 ring-white/80"></span>
        </span>
        <span class="min-w-0 flex-1">
            <span class="block text-[11px] font-extrabold uppercase tracking-[0.14em] opacity-75">Peça ao Léo</span>
            <span class="mt-0.5 block text-[17px] font-extrabold leading-tight" style="{{ $display }}">Qual é o ideal pro seu ambiente?</span>
            <span class="mt-0.5 block text-[13px] font-medium opacity-80">Responda 5 perguntinhas e eu te indico o aparelho certo.</span>
        </span>
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 transition group-hover:translate-x-0.5">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
        </span>
    </button>

    {{-- Conversa --}}
    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex items-stretch justify-center sm:items-center sm:p-6" style="background-color: rgba(0,0,0,0.6);" @click.self="close()" @keydown.escape.window="open && close()">
            <div class="relative flex h-full w-full flex-col overflow-hidden sm:h-[min(86vh,720px)] sm:max-w-lg sm:rounded-[32px]" style="background-color: {{ $bg }}; color: {{ $fg }}; box-shadow: 0 40px 100px -30px rgba(0,0,0,0.7);">
                {{-- Topo --}}
                <div class="flex shrink-0 items-center gap-3 px-4 py-3" style="padding-top: max(0.75rem, env(safe-area-inset-top)); border-bottom: 1px solid color-mix(in srgb, {{ $fg }} 9%, transparent);">
                    <button type="button" @click="close()" aria-label="Fechar" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full" style="{{ $glass }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                    <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-10 w-10 shrink-0 rounded-full">
                    <div class="min-w-0 flex-1">
                        <p class="text-[15px] font-extrabold leading-tight">Léo</p>
                        <p class="truncate text-[12px] font-medium" style="{{ $soft }}">Te ajudando a escolher na {{ $tenantNow->name }}</p>
                    </div>
                    <span class="shrink-0 text-[12px] font-bold tabular-nums" style="{{ $soft }}" x-show="! result" x-text="Math.min(step + 1, questions.length) + '/' + questions.length"></span>
                </div>
                <div class="h-1 shrink-0" style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent);">
                    <div class="h-full transition-all duration-300" style="background-color: {{ $btn }};" :style="{ width: (result ? 100 : (step / questions.length) * 100) + '%' }"></div>
                </div>

                {{-- Mensagens --}}
                <div x-ref="feed" class="min-h-0 flex-1 space-y-3 overflow-y-auto px-4 py-5">
                    <template x-for="(m, k) in chat" :key="k">
                        <div :class="m.from === 'me' ? 'flex justify-end' : 'flex items-end gap-2'">
                            <img x-show="m.from === 'leo'" src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 shrink-0 rounded-full">
                            <div class="max-w-[82%] rounded-2xl px-4 py-2.5 text-[15px] leading-relaxed"
                                 :class="m.from === 'me' ? 'rounded-br-md font-semibold' : 'rounded-bl-md'"
                                 :style="m.from === 'me' ? 'background-color: {{ $btn }}; color: {{ $theme['text'] }};' : '{{ $glass }}'"
                                 x-html="m.html"></div>
                        </div>
                    </template>

                    {{-- Resultado --}}
                    <template x-if="result">
                        <div class="space-y-3 pt-1">
                            <div class="rounded-3xl p-5 text-center" style="background: linear-gradient(135deg, {{ $btn }} 0%, color-mix(in srgb, {{ $btn }} 70%, #000) 100%); color: {{ $theme['text'] }};">
                                <p class="text-[12px] font-extrabold uppercase tracking-[0.14em] opacity-75">O ideal pro seu ambiente</p>
                                <p class="mt-1 text-[40px] font-extrabold leading-none tracking-tight" style="{{ $display }}" x-text="fmt(result.ideal) + ' BTUs'"></p>
                                <p class="mt-2 text-[13px] font-medium opacity-80" x-text="'Pela conta, o ambiente precisa de uns ' + fmt(result.need) + ' BTUs.'"></p>
                            </div>

                            <template x-if="result.matches.length">
                                <div>
                                    <p class="mb-2 mt-4 text-[12px] font-extrabold uppercase tracking-[0.14em]" style="{{ $soft }}" x-text="result.matches.length === 1 ? 'Esse aqui serve certinho' : 'Esses aqui servem certinho'"></p>
                                    <div class="space-y-2">
                                        <template x-for="p in result.matches" :key="p.id">
                                            <button type="button" @click="see(p.id)" class="flex w-full items-center gap-3 rounded-2xl p-2.5 text-left transition hover:scale-[1.01]" style="{{ $glass }}">
                                                <span class="h-16 w-16 shrink-0 overflow-hidden rounded-xl" style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent);">
                                                    <img x-show="p.thumb" :src="p.thumb" alt="" class="h-full w-full object-cover">
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="line-clamp-2 block text-[14px] font-bold leading-tight" x-text="p.name"></span>
                                                    <span class="mt-1 flex flex-wrap items-center gap-1.5">
                                                        <span class="text-[15px] font-extrabold" style="{{ $display }}" x-text="p.price !== null ? 'R$ ' + money(p.price) : 'Sob consulta'"></span>
                                                        <span x-show="p.inverter" class="rounded-full px-2 py-0.5 text-[10.5px] font-bold" style="background-color: color-mix(in srgb, {{ $btn }} 14%, transparent); color: {{ $btn }};">Inverter</span>
                                                    </span>
                                                </span>
                                                <span class="shrink-0 text-[13px] font-bold" style="color: {{ $btn }};">Ver</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <p class="px-1 text-[12px] leading-relaxed" style="{{ $soft }}">É uma estimativa pelo tamanho e uso do ambiente. Na instalação a loja confere tudo (posição, parede, janela) pra garantir.</p>
                        </div>
                    </template>
                </div>

                {{-- Respostas --}}
                <div class="shrink-0 px-4 pt-3" style="padding-bottom: max(1rem, env(safe-area-inset-bottom)); border-top: 1px solid color-mix(in srgb, {{ $fg }} 9%, transparent);">
                    <template x-if="! result && current">
                        <div>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="o in current.opts" :key="o[1]">
                                    <button type="button" @click="answer(o[0], o[1])" class="rounded-full px-4 py-2.5 text-[14px] font-bold transition hover:scale-[1.03] active:scale-95" style="{{ $glass }}" x-text="o[1]"></button>
                                </template>
                            </div>
                            <template x-if="current.key === 'm2'">
                                <form @submit.prevent="typed()" class="mt-3 flex items-center gap-2">
                                    <input type="number" inputmode="decimal" min="1" max="500" x-model="m2Typed" placeholder="Ou digite os m² (ex.: 14)"
                                           class="h-11 min-w-0 flex-1 rounded-2xl px-4 text-[16px] font-semibold placeholder:font-medium placeholder:opacity-50 focus:outline-none focus:ring-2"
                                           style="{{ $glass }} color: {{ $fg }}; --tw-ring-color: {{ $btn }};">
                                    <button type="submit" class="h-11 shrink-0 rounded-2xl px-5 text-[14px] font-extrabold" style="{{ $primary }}">OK</button>
                                </form>
                            </template>
                            <button type="button" x-show="step > 0" @click="undo()" class="mt-3 text-[13px] font-bold" style="{{ $soft }}">← Voltar uma pergunta</button>
                        </div>
                    </template>

                    <template x-if="result">
                        <div class="space-y-2">
                            <a x-show="config.whatsapp" :href="waLink()" target="_blank" rel="noopener"
                               class="ardesk-shine flex h-12 w-full items-center justify-center gap-2 rounded-2xl text-[15px] font-extrabold transition hover:brightness-110" style="{{ $primary }}">
                                {!! $waIcon !!} Falar com a loja sobre isso
                            </a>
                            <button type="button" @click="start()" class="flex h-11 w-full items-center justify-center rounded-2xl text-[14px] font-bold" style="{{ $glass }}">Calcular outro ambiente</button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>

@once
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('leoAmbiente', () => ({
                open: false, step: 0, chat: [], ans: {}, result: null, m2Typed: '', products: [], config: {},
                questions: [
                    { key: 'room', q: 'Oi! Sou o Léo. Te ajudo a escolher o ar certo, sem gastar à toa. <b>Pra qual ambiente é?</b>',
                      opts: [['quarto', 'Quarto'], ['sala', 'Sala'], ['escritorio', 'Escritório'], ['cozinha', 'Cozinha'], ['comercio', 'Loja / comércio']] },
                    { key: 'm2', q: '<b>Qual o tamanho, mais ou menos?</b> Se não souber, multiplica a largura pelo comprimento (ex.: 3 m × 4 m = 12 m²).',
                      opts: [[9, 'Até 9 m²'], [12, '10 a 12 m²'], [15, '13 a 15 m²'], [20, '16 a 20 m²'], [25, '21 a 25 m²'], [30, '26 a 30 m²'], [40, '31 a 40 m²'], [50, 'Mais de 40 m²']] },
                    { key: 'sun', q: '<b>Bate sol nesse ambiente?</b> O sol da tarde é o que mais esquenta.',
                      opts: [['tarde', 'Sim, à tarde'], ['manha', 'Só de manhã'], ['nao', 'Quase não bate']] },
                    { key: 'people', q: '<b>Quantas pessoas costumam ficar lá ao mesmo tempo?</b>',
                      opts: [[2, '1 ou 2'], [4, '3 ou 4'], [6, '5 ou mais']] },
                    { key: 'devices', q: '<b>E aparelhos que esquentam</b>, como TV, computador ou geladeira?',
                      opts: [[0, 'Nenhum'], [2, '1 ou 2'], [4, '3 ou mais']] },
                ],
                init() {
                    try { this.products = JSON.parse(this.$el.querySelector('[data-leo-products]').textContent) || []; } catch (e) {}
                    try { this.config = JSON.parse(this.$el.querySelector('[data-leo-config]').textContent) || {}; } catch (e) {}
                    if (new URLSearchParams(location.search).get('leo') === 'ambiente') this.start();
                },
                get current() { return this.questions[this.step] || null; },
                fmt(n) { return Number(n).toLocaleString('pt-BR'); },
                money(n) { return Number(n).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
                esc(s) { const d = document.createElement('div'); d.textContent = String(s); return d.innerHTML; },
                start() {
                    this.open = true; this.step = 0; this.ans = {}; this.result = null; this.m2Typed = '';
                    this.chat = [{ from: 'leo', html: this.questions[0].q }];
                    document.documentElement.style.overflow = 'hidden';
                },
                resume() { if (this.result) { this.open = true; document.documentElement.style.overflow = 'hidden'; } else { this.start(); } },
                close() { this.open = false; document.documentElement.style.overflow = ''; },
                scroll() { this.$nextTick(() => { const f = this.$refs.feed; if (f) f.scrollTo({ top: f.scrollHeight, behavior: 'smooth' }); }); },
                answer(value, label) {
                    const q = this.current; if (! q) return;
                    this.ans[q.key] = value;
                    this.chat.push({ from: 'me', html: this.esc(label) });
                    this.step++;
                    if (this.step < this.questions.length) {
                        setTimeout(() => { this.chat.push({ from: 'leo', html: this.questions[this.step].q }); this.scroll(); }, 250);
                    } else {
                        setTimeout(() => this.finish(), 300);
                    }
                    this.scroll();
                },
                typed() {
                    const n = parseFloat(String(this.m2Typed).replace(',', '.'));
                    if (! n || n <= 0 || n > 500) return;
                    this.answer(n, this.fmt(n) + ' m²');
                    this.m2Typed = '';
                },
                undo() {
                    if (this.step === 0 || this.result) return;
                    this.chat.pop(); // pergunta atual
                    this.chat.pop(); // minha última resposta
                    this.step--;
                    delete this.ans[this.questions[this.step].key];
                },
                finish() {
                    const a = this.ans;
                    let perM2 = a.sun === 'tarde' ? 800 : 600;
                    if (a.room === 'comercio') perM2 += 100;
                    let need = a.m2 * perM2 + Math.max(0, a.people - 2) * 600 + a.devices * 600;
                    if (a.room === 'cozinha') need += 1800; // fogão e forno
                    need = Math.round(need / 100) * 100;

                    const standard = [7000, 9000, 12000, 18000, 22000, 24000, 30000, 36000, 48000, 60000];
                    const ideal = standard.find(c => c >= need * 0.95) || null;

                    // No catálogo: a menor capacidade que dá conta (5% de folga pra arredondamento).
                    const available = this.products.filter(p => ! p.soldOut);
                    const caps = [...new Set(available.map(p => p.btu))].sort((x, y) => x - y);
                    const best = caps.find(c => c >= need * 0.95);
                    const matches = best ? available.filter(p => p.btu === best)
                        .sort((x, y) => (y.inverter - x.inverter) || ((x.price ?? 1e9) - (y.price ?? 1e9))).slice(0, 4) : [];

                    const rooms = { quarto: 'um quarto', sala: 'uma sala', escritorio: 'um escritório', cozinha: 'uma cozinha', comercio: 'uma loja' };
                    const sun = { tarde: 'com sol da tarde', manha: 'com sol só de manhã', nao: 'quase sem sol' }[a.sun];
                    const where = rooms[a.room] + ' de ' + this.fmt(a.m2) + ' m², ' + sun;
                    let text;

                    if (! ideal) {
                        text = 'Pra ' + where + ', a conta passa de 60.000 BTUs. Nesse caso o melhor é a loja fazer um projeto, às vezes com mais de um aparelho. Chama eles no WhatsApp que eles te orientam.';
                    } else if (best && best === ideal) {
                        text = 'Pronto! Pra ' + where + ', o ideal é <b>' + this.fmt(ideal) + ' BTUs</b>. Separei aqui o que temos no catálogo nessa medida.';
                    } else if (best) {
                        text = 'Pra ' + where + ', o ideal é a partir de <b>' + this.fmt(ideal) + ' BTUs</b>. No catálogo, o mais indicado agora é o de <b>' + this.fmt(best) + ' BTUs</b>: dá conta do ambiente com folga.';
                    } else {
                        text = 'Pra ' + where + ', o ideal é <b>' + this.fmt(ideal) + ' BTUs</b>. No momento não temos essa capacidade no catálogo (os menores não iam dar conta e o aparelho ia trabalhar no limite). Fala com a loja que eles conseguem pra você.';
                    }
                    if (best && ideal && caps.some(c => c < best)) {
                        text += ' Um menor que isso não ia gelar direito e gastaria mais energia.';
                    }

                    this.result = { need, ideal: ideal || need, best, matches };
                    this.chat.push({ from: 'leo', html: text });
                    // Mostra a resposta do Léo do começo (e o resultado logo abaixo).
                    setTimeout(() => {
                        const bubbles = this.$refs.feed ? this.$refs.feed.querySelectorAll('[x-html]') : [];
                        const last = bubbles[bubbles.length - 1];
                        if (last) this.$refs.feed.scrollTo({ top: last.offsetTop - 16, behavior: 'smooth' });
                    }, 80);
                },
                waLink() {
                    if (! this.result) return '#';
                    const rooms = { quarto: 'quarto', sala: 'sala', escritorio: 'escritório', cozinha: 'cozinha', comercio: 'loja' };
                    const msg = 'Olá! Usei o Léo no catálogo: ' + rooms[this.ans.room] + ' de ' + this.fmt(this.ans.m2) + ' m², '
                        + ({ tarde: 'sol da tarde', manha: 'sol de manhã', nao: 'pouco sol' })[this.ans.sun]
                        + '. Ele indicou ' + this.fmt(this.result.best || this.result.ideal) + ' BTUs. Podem me ajudar?';
                    return 'https://wa.me/' + this.config.whatsapp + '?text=' + encodeURIComponent(msg);
                },
                see(id) { this.close(); this.$wire.viewProduct(id); },
            }));
        });
    </script>
@endonce
