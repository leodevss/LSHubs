<?php

namespace App\Livewire\Dev\Prospeccao\Prospects;

use App\Models\Interacao;
use App\Models\Prospect;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Show extends Component
{
    public Prospect $prospect;

    public string $nomeNegocio = '';

    public string $segmento = '';

    public string $cidade = '';

    public string $telefoneWhatsapp = '';

    public string $instagramHandle = '';

    public string $linkBioAtual = '';

    public bool $usaLinktree = false;

    public string $gancho = '';

    public string $observacoes = '';

    public string $novoStatus = '';

    public ?string $proximoFollowup = null;

    public string $novaInteracaoCanal = 'whatsapp';

    public string $novaInteracaoDirecao = 'enviada';

    public string $novaInteracaoConteudo = '';

    public function mount(Prospect $prospect): void
    {
        $this->prospect = $prospect;
        $this->nomeNegocio = $prospect->nome_negocio;
        $this->segmento = $prospect->segmento;
        $this->cidade = $prospect->cidade ?? '';
        $this->telefoneWhatsapp = $prospect->telefone_whatsapp ?? '';
        $this->instagramHandle = $prospect->instagram_handle ?? '';
        $this->linkBioAtual = $prospect->link_bio_atual ?? '';
        $this->usaLinktree = $prospect->usa_linktree;
        $this->gancho = $prospect->gancho ?? '';
        $this->observacoes = $prospect->observacoes ?? '';
        $this->novoStatus = $prospect->status;
        $this->proximoFollowup = $prospect->data_proximo_followup?->toDateString();
    }

    public function salvarDados(): void
    {
        $this->validate([
            'nomeNegocio' => ['required', 'string', 'max:255'],
            'segmento' => ['required', 'in:'.implode(',', array_keys(Prospect::segmentos()))],
            'cidade' => ['nullable', 'string', 'max:255'],
            'telefoneWhatsapp' => ['nullable', 'string', 'max:30'],
            'instagramHandle' => ['nullable', 'string', 'max:255'],
            'linkBioAtual' => ['nullable', 'url', 'max:255'],
            'gancho' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string'],
        ]);

        $this->prospect->update([
            'nome_negocio' => $this->nomeNegocio,
            'segmento' => $this->segmento,
            'cidade' => $this->cidade ?: null,
            'telefone_whatsapp' => $this->telefoneWhatsapp ?: null,
            'instagram_handle' => $this->instagramHandle ?: null,
            'link_bio_atual' => $this->linkBioAtual ?: null,
            'usa_linktree' => $this->usaLinktree,
            'gancho' => $this->gancho ?: null,
            'observacoes' => $this->observacoes ?: null,
        ]);

        $this->dispatch('prospect-saved');
    }

    public function salvarStatus(): void
    {
        $this->validate([
            'novoStatus' => ['required', 'in:'.implode(',', array_keys(Prospect::statuses()))],
        ]);

        $this->prospect->atualizarStatus($this->novoStatus);
        $this->prospect->refresh();
        $this->proximoFollowup = $this->prospect->data_proximo_followup?->toDateString();

        $this->dispatch('prospect-saved');
    }

    /** Troca o status com um toque (os botões de etapa da ficha). */
    public function mudarStatus(string $status): void
    {
        $this->novoStatus = $status;
        $this->salvarStatus();
    }

    /** Atalhos do follow-up: amanhã, em 3 dias, em 1 semana. */
    public function followupEm(int $dias): void
    {
        $this->proximoFollowup = now()->addDays($dias)->toDateString();
        $this->salvarFollowup();
    }

    public function definirTemperatura(string $temperatura): void
    {
        $this->prospect->update(['temperatura' => $temperatura]);
    }

    /**
     * Exclusão definitiva (Prospect não tem SoftDeletes) -- as interações
     * ligadas vão junto via cascadeOnDelete() na migration, não fica lixo
     * órfão no banco.
     */
    public function excluir()
    {
        $this->prospect->delete();

        return $this->redirectRoute('dev.prospeccao.prospects.index', navigate: true);
    }

    public function salvarFollowup(): void
    {
        $this->validate(['proximoFollowup' => ['nullable', 'date']]);

        $this->prospect->update(['data_proximo_followup' => $this->proximoFollowup ?: null]);

        $this->dispatch('prospect-saved');
    }

    public function registrarInteracao(): void
    {
        $this->validate([
            'novaInteracaoCanal' => ['required', 'in:'.implode(',', array_keys(Interacao::canais()))],
            'novaInteracaoDirecao' => ['required', 'in:'.implode(',', array_keys(Interacao::direcoes()))],
            'novaInteracaoConteudo' => ['nullable', 'string'],
        ]);

        $this->prospect->interacoes()->create([
            'canal' => $this->novaInteracaoCanal,
            'direcao' => $this->novaInteracaoDirecao,
            'conteudo' => $this->novaInteracaoConteudo ?: null,
            'data' => now(),
        ]);

        $this->prospect->update(['data_ultimo_contato' => now()->toDateString()]);

        $this->novaInteracaoConteudo = '';

        $this->dispatch('prospect-saved');
    }

    public function render()
    {
        return view('livewire.dev.prospeccao.prospects.show', [
            'interacoes' => $this->prospect->interacoes,
        ]);
    }
}
