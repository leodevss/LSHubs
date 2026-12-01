<div x-data="roteiroPresencial()" x-cloak>
    <x-dev.header title="Roteiro de venda presencial — pet shops" subtitle="Um quiz de diagnóstico pro dono do pet shop responder: ele mesmo percebe onde tá perdendo cliente no banho e tosa, sem você precisar convencer de nada.">
        <button type="button" @click="novaVisita()" class="rounded-xl bg-white px-3.5 py-2.5 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-200 transition hover:ring-neutral-300">Nova visita</button>
    </x-dev.header>

    {{-- Barra de progresso: clicável pra voltar em qualquer passo já visto. --}}
    <div class="flex items-center gap-1.5 mb-6">
        <template x-for="n in total" :key="n">
            <button type="button" @click="n <= maxReached && (step = n)"
                    class="h-2 flex-1 rounded-full transition-colors"
                    :class="n === step ? 'bg-emerald-400' : (n <= maxReached ? 'bg-emerald-400/30' : 'bg-neutral-100')"></button>
        </template>
    </div>

    <div class="space-y-4">
        {{-- Passo 1: Abertura --}}
        <div x-show="step === 1" x-transition class="rounded-2xl bg-white ring-1 ring-neutral-200  p-5">
            <h2 class="mb-3 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-700">1. Abertura</h2>
            <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800">
                "Oi, tudo bem? Eu sou o Leo, trabalho ajudando pet shop daqui da região a organizar o agendamento de banho e tosa pelo Instagram. Posso te fazer 4 perguntas bem rápidas? É tipo um raio-x de 1 minuto, sem compromisso nenhum."
            </p>
            <p class="text-xs text-slate-500 mt-2">Mostra o celular pra ele e deixa ele mesmo tocar na resposta em cada pergunta -- é isso que faz ele perceber sozinho onde tá perdendo cliente. Se disser que não tem tempo agora, abre "Objeções" aqui embaixo.</p>
        </div>

        {{-- Passos 2-5: perguntas de diagnóstico, de múltipla escolha, respondidas pelo próprio dono --}}
        <template x-for="(q, index) in perguntas" :key="q.key">
            <div x-show="step === index + 2" x-transition class="rounded-2xl bg-white ring-1 ring-neutral-200  p-5">
                <h2 class="mb-3 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-700" x-text="(index + 2) + '. Pergunta ' + (index + 1) + ' de ' + perguntas.length"></h2>
                <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800" x-text="q.pergunta"></p>
                <p class="text-xs text-slate-500 mt-3 mb-2">Toca a opção que ele responder:</p>
                <div class="space-y-2">
                    <template x-for="opcao in q.opcoes" :key="opcao">
                        <button type="button" @click="responder(q.key, opcao)"
                                class="w-full text-left rounded-xl px-3.5 py-3 text-sm font-medium transition-colors"
                                :class="notes[q.key] === opcao ? 'bg-emerald-500 text-white' : 'bg-neutral-50 text-slate-700 ring-1 ring-neutral-200 hover:ring-emerald-400/30'"
                                x-text="opcao"></button>
                    </template>
                </div>
            </div>
        </template>

        {{-- Passo 6: Demonstração --}}
        <div x-show="step === 6" x-transition class="rounded-2xl bg-white ring-1 ring-neutral-200  p-5">
            <h2 class="mb-3 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-700">6. Demonstração ao vivo</h2>
            <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800 mb-3">"Pelas respostas, dá pra ver que tem espaço pra melhorar, né? Deixa eu te mostrar como funcionaria aqui pra vocês."</p>
            <p class="text-xs text-slate-500 mb-3">Mostra no celular, nessa ordem -- marca conforme for mostrando:</p>
            <div class="space-y-2">
                <label class="flex items-center gap-2.5 bg-neutral-50 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="notes.demo1" @change="salvar()" class="rounded border-neutral-300 bg-neutral-100 text-emerald-500 focus:ring-emerald-400/50">
                    Abre o Hub de um cliente de exemplo (ou já cadastra o dele, se topar)
                </label>
                <label class="flex items-center gap-2.5 bg-neutral-50 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="notes.demo2" @change="salvar()" class="rounded border-neutral-300 bg-neutral-100 text-emerald-500 focus:ring-emerald-400/50">
                    Mostra a agenda de banho e tosa -- cliente vendo horário livre e marcando sozinho
                </label>
                <label class="flex items-center gap-2.5 bg-neutral-50 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="notes.demo3" @change="salvar()" class="rounded border-neutral-300 bg-neutral-100 text-emerald-500 focus:ring-emerald-400/50">
                    Mostra o catálogo com ração, petisco e acessório com preço
                </label>
                <label class="flex items-center gap-2.5 bg-neutral-50 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="notes.demo4" @change="salvar()" class="rounded border-neutral-300 bg-neutral-100 text-emerald-500 focus:ring-emerald-400/50">
                    Mostra o botão de WhatsApp -- "se preferir falar, tem esse botão também"
                </label>
            </div>
            <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800 mt-3">"Tudo isso fica com o nome de vocês, não com o meu."</p>
        </div>

        {{-- Passo 7: Diferencial --}}
        <div x-show="step === 7" x-transition class="rounded-2xl bg-white ring-1 ring-neutral-200  p-5">
            <h2 class="mb-3 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-700">7. Diferencial</h2>
            <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800">
                "E o melhor: assim que o cliente agenda, ele recebe uma confirmação automática no WhatsApp, do próprio número de vocês — ninguém da recepção precisa digitar nada, mas o cliente continua sentindo que é a loja falando com ele direto, na hora."
            </p>
            <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800 mt-2">
                "E também não fica com aquele link genérico, tipo linktr.ee/nomedopetshop — fica com o domínio de vocês mesmo, tipo petshopamigo.com.br. Passa outra cara, mais profissional."
            </p>
        </div>

        {{-- Passo 8: Preço e fechamento --}}
        <div x-show="step === 8" x-transition class="rounded-2xl bg-emerald-500/[0.06] ring-1 ring-emerald-500/20  p-5">
            <h2 class="mb-3 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-700">8. Preço e fechamento</h2>
            <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800">
                "Fica R$500 de implementação, já incluindo o domínio próprio — eu configuro tudo, você não mexe em nada. Depois, R$129,90 por mês. Se não fizer sentido pra vocês nos primeiros 7 dias, devolvo o dinheiro, sem pergunta. Posso já gerar o pagamento aqui, é só PIX."
            </p>
            <p class="text-xs text-slate-500 mt-2 mb-3">Se topar: abre o "Gerar cobrança" na ficha do cliente, PIX, e mostra o QR code ali na hora. Fecha tudo numa visita só.</p>
            <p class="text-xs text-slate-500 mb-1.5">Como ficou?</p>
            <div class="flex gap-2">
                <button type="button" @click="notes.resultado = 'fechou'; salvar()"
                        class="flex-1 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors"
                        :class="notes.resultado === 'fechou' ? 'bg-emerald-500 text-white' : 'bg-neutral-50 text-slate-700 ring-1 ring-neutral-200'">Fechou</button>
                <button type="button" @click="notes.resultado = 'vai_pensar'; salvar()"
                        class="flex-1 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors"
                        :class="notes.resultado === 'vai_pensar' ? 'bg-amber-500 text-white' : 'bg-neutral-50 text-slate-700 ring-1 ring-neutral-200'">Vai pensar</button>
                <button type="button" @click="notes.resultado = 'nao_quis'; salvar()"
                        class="flex-1 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors"
                        :class="notes.resultado === 'nao_quis' ? 'bg-rose-500 text-white' : 'bg-neutral-50 text-slate-700 ring-1 ring-neutral-200'">Não quis</button>
            </div>
        </div>

        {{-- Passo 9: Resumo --}}
        <div x-show="step === 9" x-transition class="rounded-2xl bg-white ring-1 ring-neutral-200  p-5">
            <h2 class="mb-3 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-700">9. Resumo do diagnóstico</h2>
            <div class="space-y-2 text-sm">
                <template x-for="q in perguntas" :key="'resumo-' + q.key">
                    <div x-show="notes[q.key]" class="bg-neutral-50 rounded-xl px-3.5 py-2.5">
                        <span class="text-xs text-slate-500 block mb-0.5" x-text="q.pergunta"></span>
                        <span x-text="notes[q.key]" class="text-slate-700"></span>
                    </div>
                </template>
            </div>
            <p class="text-sm text-slate-700 mt-4">Agora é levar isso pra ficha do prospect: marca o gancho (o que mais chamou atenção nas respostas), o status e segue pro próximo.</p>
            <button type="button" @click="novaVisita()" class="mt-4 w-full rounded-xl px-4 py-3 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white transition-colors">Começar nova visita</button>
        </div>
    </div>

    {{-- Navegação --}}
    <div class="flex items-center gap-2 mt-4" x-show="step < 9">
        <button type="button" @click="step > 1 && step--" x-show="step > 1"
                class="rounded-xl px-4 py-3 text-sm font-medium bg-neutral-100 hover:bg-neutral-100 text-slate-700 ring-1 ring-neutral-200 transition-colors">Voltar</button>
        <button type="button" @click="avancar()" :disabled="!podeAvancar()"
                class="flex-1 rounded-xl px-4 py-3 text-sm font-medium transition-colors"
                :class="podeAvancar() ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-neutral-100 text-slate-400 cursor-not-allowed'"
                x-text="step === 8 ? 'Ver resumo' : 'Próxima'"></button>
    </div>

    {{-- Objeções: sempre acessível, não faz parte da sequência (não é algo que sempre acontece). --}}
    <div class="mt-6">
        <button type="button" @click="showObjecoes = !showObjecoes"
                class="w-full flex items-center justify-between rounded-2xl bg-white ring-1 ring-neutral-200  px-5 py-3.5 text-sm font-medium text-slate-700">
            <span>Objeções comuns</span>
            <span x-text="showObjecoes ? '−' : '+'" class="text-slate-500"></span>
        </button>
        <div x-show="showObjecoes" x-transition x-cloak class="rounded-2xl bg-white ring-1 ring-neutral-200  p-5 mt-2 space-y-3">
            <div>
                <p class="text-xs text-slate-500 mb-1">Achou caro</p>
                <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800">"Entendo. Pensa assim: R$129,90 por mês dá menos de R$5 por dia, pra parar de perder cliente respondendo a mesma pergunta toda hora."</p>
            </div>
            <div>
                <p class="text-xs text-slate-500 mb-1">Vou pensar</p>
                <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800">"Sem problema, claro. Só uma coisa: se depois quiser seguir, é só me chamar — o domínio que eu separei fica reservado por uns dias."</p>
            </div>
            <div>
                <p class="text-xs text-slate-500 mb-1">Preciso falar com o responsável</p>
                <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800">"Perfeito, tem o contato dele? Posso te deixar meu WhatsApp ou e-mail pra passar."</p>
            </div>
            <div>
                <p class="text-xs text-slate-500 mb-1">Já uso um sistema de gestão (tipo SimplesVet)</p>
                <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800">"Que bom, ótimo pra gestão interna! O LSHubs não substitui isso -- ele roda 100% por fora, só como uma vitrine pro cliente: catálogo, dúvidas e agendamento sozinho, direto pelo Instagram. Vocês continuam usando o sistema de vocês perfeitamente pra gestão interna."</p>
                <p class="text-xs text-slate-500 mt-1">Troca "sistema de vocês" pelo nome que ele falar (SimplesVet, Vetsoft, etc.) -- mostra que você prestou atenção.</p>
            </div>
            <div>
                <p class="text-xs text-slate-500 mb-1">Já tem uma agenda de papel/caderno</p>
                <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800">"Funciona, mas imagina não depender de anotar certinho toda hora e nunca mais rasurar um horário -- o cliente já vê os horários livres e marca sozinho, sem precisar ligar nem esperar vocês responderem."</p>
            </div>
            <div>
                <p class="text-xs text-slate-500 mb-1">Sem tempo agora</p>
                <p class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 px-4 py-3 text-[15px] leading-relaxed text-neutral-800">"Tranquilo, não precisa ser agora. Só um minuto pra eu deixar meu contato, aí você me chama quando quiser."</p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl bg-white ring-1 ring-neutral-200  p-5 mt-4">
        <h2 class="text-xs font-semibold uppercase tracking-wide text-amber-600 mb-2">Lembrete</h2>
        <p class="text-sm text-slate-700">Depois de cada pergunta, <span class="text-neutral-900 font-semibold">silêncio</span>. Deixa ele tocar na resposta e comentar se quiser, não empurra explicação em cima de explicação. Quem se convence sozinho compra mais fácil do que quem é convencido.</p>
    </div>

    <script>
        function roteiroPresencial() {
            return {
                total: 9,
                step: 1,
                maxReached: 1,
                showObjecoes: false,
                perguntas: [
                    {
                        key: 'q1',
                        pergunta: 'Quando alguém manda mensagem perguntando se tem horário de banho e tosa pra hoje ou amanhã, vocês respondem na hora, sempre?',
                        opcoes: ['Sempre', 'Às vezes demora', 'Quase nunca dá tempo'],
                    },
                    {
                        key: 'q2',
                        pergunta: 'Pra saber o preço do banho, da tosa ou de uma ração específica, o cliente geralmente precisa mandar mensagem perguntando?',
                        opcoes: ['Sim, sempre por mensagem', 'Às vezes', 'Não, já tem em algum lugar visível'],
                    },
                    {
                        key: 'q3',
                        pergunta: 'Vocês sabem, mais ou menos, quantos clientes esquecem de voltar pro banho do mês porque ninguém lembrou eles?',
                        opcoes: ['Sei bem quantos', 'Acho que tem alguns', 'Nunca parei pra pensar nisso'],
                    },
                    {
                        key: 'q4',
                        pergunta: 'Tem algum link na bio do Instagram que leva direto pra agendar o banho ou ver os produtos, sem precisar mandar mensagem?',
                        opcoes: ['Sim, tem', 'Não, é só o WhatsApp', 'Nunca pensei nisso'],
                    },
                ],
                notes: { q1: '', q2: '', q3: '', q4: '', demo1: false, demo2: false, demo3: false, demo4: false, resultado: '' },
                init() {
                    try {
                        const saved = localStorage.getItem('lshubs-roteiro-presencial');
                        if (saved) {
                            const parsed = JSON.parse(saved);
                            this.notes = { ...this.notes, ...(parsed.notes || {}) };
                            this.step = parsed.step || 1;
                            this.maxReached = parsed.maxReached || this.step;
                        }
                    } catch (e) {}
                },
                podeAvancar() {
                    const pergunta = this.perguntas[this.step - 2];
                    return ! pergunta || !! this.notes[pergunta.key];
                },
                responder(key, opcao) {
                    this.notes[key] = opcao;
                    this.salvar();
                    this.avancar();
                },
                avancar() {
                    if (this.step < this.total && this.podeAvancar()) {
                        this.step++;
                        this.maxReached = Math.max(this.maxReached, this.step);
                        this.salvar();
                    }
                },
                salvar() {
                    try {
                        localStorage.setItem('lshubs-roteiro-presencial', JSON.stringify({
                            notes: this.notes, step: this.step, maxReached: this.maxReached,
                        }));
                    } catch (e) {}
                },
                novaVisita() {
                    this.notes = { q1: '', q2: '', q3: '', q4: '', demo1: false, demo2: false, demo3: false, demo4: false, resultado: '' };
                    this.step = 1;
                    this.maxReached = 1;
                    try { localStorage.removeItem('lshubs-roteiro-presencial'); } catch (e) {}
                },
            };
        }
    </script>
</div>
