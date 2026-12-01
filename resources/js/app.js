// iOS Safari won't apply :active/:hover to <a> and other elements on tap
// unless something is listening for touch events -- this no-op listener is
// the standard workaround, needed for the Hub Digital button press feedback
// to actually show up on iPhones.
document.addEventListener('touchstart', function () {}, { passive: true });

// Léo "digitando como gente": a resposta nova chega em partes (cada parágrafo
// vira um balão), com "digitando…" antes de cada uma, num tempo proporcional
// ao tamanho do texto. Mensagens antigas (recarregar a página) aparecem na hora.
// Uso: x-data="leoTyping([120, 45], true)" -> tamanho de cada parte, e se é a resposta nova.
window.leoTyping = (lengths, fresh) => {
    const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    // Logo que a página abre, tudo que já está na tela é histórico: nada de animar.
    const animate = fresh && ! reduce && performance.now() > 1500;

    return {
        total: lengths.length,
        shown: animate ? 0 : lengths.length,
        typing: false,
        get done() { return this.shown >= this.total; },
        async init() {
            if (! animate) return;
            for (let i = 0; i < lengths.length; i++) {
                // A 1ª parte já esperou a IA pensar: aparece na hora. As outras: um "digitando"
                // curto (no máximo ~1s) -- mais que isso o chat parece travado.
                const ms = i === 0 ? 120 : Math.min(1000, 350 + lengths[i] * 5);
                this.typing = true;
                this.$dispatch('leo-scroll');
                await new Promise((r) => setTimeout(r, ms));
                this.typing = false;
                this.shown = i + 1;
                this.$dispatch('leo-scroll');
            }
        },
    };
};
