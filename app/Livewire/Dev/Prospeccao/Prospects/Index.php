<?php

namespace App\Livewire\Dev\Prospeccao\Prospects;

use App\Models\Prospect;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dev')]
class Index extends Component
{
    use WithPagination;

    public string $busca = '';

    // Pré-preenchível por link (ex.: os cards de status do Dashboard),
    // sem forçar o parâmetro pra quem só navega direto pra cá.
    #[Url]
    public string $status = '';

    public string $segmento = '';

    public string $cidade = '';

    public string $temperatura = '';

    public function updating($property): void
    {
        if (in_array($property, ['busca', 'status', 'segmento', 'cidade', 'temperatura'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $prospects = Prospect::query()
            ->when($this->busca, fn ($query) => $query->where('nome_negocio', 'like', "%{$this->busca}%"))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->when($this->segmento, fn ($query) => $query->where('segmento', $this->segmento))
            ->when($this->cidade, fn ($query) => $query->where('cidade', 'like', "%{$this->cidade}%"))
            ->when($this->temperatura, fn ($query) => $query->where('temperatura', $this->temperatura))
            ->orderByRaw('data_proximo_followup IS NULL, data_proximo_followup asc')
            ->paginate(20);

        return view('livewire.dev.prospeccao.prospects.index', [
            'prospects' => $prospects,
            'cidades' => Prospect::query()->whereNotNull('cidade')->distinct()->orderBy('cidade')->pluck('cidade'),
        ]);
    }
}
