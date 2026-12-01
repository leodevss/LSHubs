<?php

namespace App\Livewire\Dev\Prospeccao;

use App\Models\MessageTemplate;
use App\Models\Prospect;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Fila extends Component
{
    /** @var array<int, string> Mensagem em edição por prospect_id -- nunca enviada automaticamente, só compõe o link do wa.me. */
    public array $mensagens = [];

    /** @var array<int, int|string> Template escolhido por prospect_id, só para preencher uma vez. */
    public array $templateEscolhido = [];

    /** Vazio = todas as cidades. */
    public string $cidade = '';

    public function aplicarTemplate(int $prospectId): void
    {
        $templateId = $this->templateEscolhido[$prospectId] ?? null;

        if (! $templateId) {
            return;
        }

        $template = MessageTemplate::query()->find($templateId);
        $prospect = Prospect::query()->find($prospectId);

        if ($template && $prospect) {
            $this->mensagens[$prospectId] = $template->renderPara($prospect);
        }
    }

    /**
     * Aplica uma das sugestões prontas de gancho (Prospect::sugestoesGancho)
     * direto da Fila -- salva no prospect (fica registrado pra próxima vez
     * também) e reaplica o template já escolhido, se tiver, pra mensagem no
     * textarea atualizar sozinha em vez de ficar com o texto velho.
     */
    public function usarSugestaoGancho(int $prospectId, string $gancho): void
    {
        if (! in_array($gancho, Prospect::sugestoesGancho(), true)) {
            return;
        }

        Prospect::query()->findOrFail($prospectId)->update(['gancho' => $gancho]);

        $this->aplicarTemplate($prospectId);
    }

    public function marcarAbordado(int $prospectId): void
    {
        $prospect = Prospect::query()->findOrFail($prospectId);
        $prospect->marcarComoAbordado($this->mensagens[$prospectId] ?? null);

        unset($this->mensagens[$prospectId], $this->templateEscolhido[$prospectId]);

        $this->dispatch('prospect-atualizado', mensagem: 'Marcado como abordado. Próximo follow-up em 3 dias.');
    }

    public function adiar(int $prospectId): void
    {
        Prospect::query()->findOrFail($prospectId)->adiarFollowup(1);

        $this->dispatch('prospect-atualizado', mensagem: 'Adiado para amanhã.');
    }

    /**
     * Descarte rápido direto da fila -- antes só dava pra marcar
     * "recusou"/"sem resposta" abrindo a Ficha, então na correria a maioria
     * acabava clicando "Marcar como abordado" de novo só pra sumir da lista
     * de hoje, o que reagendava +3 dias e trazia o mesmo prospect de volta.
     */
    public function marcarSemResposta(int $prospectId): void
    {
        Prospect::query()->findOrFail($prospectId)->atualizarStatus('sem_resposta');

        unset($this->mensagens[$prospectId], $this->templateEscolhido[$prospectId]);

        $this->dispatch('prospect-atualizado', mensagem: 'Marcado como sem resposta. Não volta mais pra fila sozinho.');
    }

    public function marcarRecusou(int $prospectId): void
    {
        Prospect::query()->findOrFail($prospectId)->atualizarStatus('recusou');

        unset($this->mensagens[$prospectId], $this->templateEscolhido[$prospectId]);

        $this->dispatch('prospect-atualizado', mensagem: 'Marcado como recusou. Não volta mais pra fila.');
    }

    /** Carrega o texto de um passo específico da sequência (ver $sequenciasPorSegmento em render()). */
    public function usarPasso(int $prospectId, int $templateId): void
    {
        $this->templateEscolhido[$prospectId] = $templateId;
        $this->aplicarTemplate($prospectId);
    }

    public function render()
    {
        $limiteNovos = (int) config('prospeccao.fila_limite_novos');

        // "enviadas_count" estima em qual passo da sequência o prospect tá
        // agora -- 0 enviadas = ainda não mandou nada, sugere o passo 1; 1
        // enviada = já mandou a primeira, sugere o passo 2, etc.
        $contarEnviadas = fn ($query) => $query->withCount(['interacoes as enviadas_count' => fn ($q) => $q->where('direcao', 'enviada')]);

        $novos = Prospect::query()
            ->where('status', 'novo')
            ->when($this->cidade, fn ($query) => $query->where('cidade', $this->cidade))
            ->tap($contarEnviadas)
            ->oldest()
            ->take($limiteNovos)
            ->get();

        $followupsVencidos = Prospect::query()
            ->whereNotNull('data_proximo_followup')
            ->where('data_proximo_followup', '<=', now()->toDateString())
            ->whereNotIn('status', Prospect::statusesSemFollowup())
            ->when($this->cidade, fn ($query) => $query->where('cidade', $this->cidade))
            ->tap($contarEnviadas)
            ->orderBy('data_proximo_followup')
            ->get();

        $fila = $novos->concat($followupsVencidos)->unique('id');

        return view('livewire.dev.prospeccao.fila', [
            'fila' => $fila,
            'templates' => MessageTemplate::query()->orderBy('titulo')->get(),
            // Sequência de abordagem por segmento, na ordem certa -- quando
            // um segmento só tem 1 template de abordagem (a maioria, hoje),
            // isso não muda nada visualmente; só entra em ação quando
            // existir mais de um passo cadastrado pro mesmo segmento.
            'sequenciasPorSegmento' => MessageTemplate::query()
                ->where('tipo', 'abordagem')
                ->orderBy('ordem')
                ->get()
                ->groupBy(fn (MessageTemplate $t) => $t->segmento ?? '_todos'),
            // Lista fixa de cidades com prospect cadastrado, não só as que
            // aparecem na fila de hoje -- senão o filtro escolhido some das
            // opções assim que a fila daquela cidade esvazia.
            'cidades' => Prospect::query()
                ->whereNotNull('cidade')
                ->where('cidade', '!=', '')
                ->distinct()
                ->orderBy('cidade')
                ->pluck('cidade'),
        ]);
    }
}
