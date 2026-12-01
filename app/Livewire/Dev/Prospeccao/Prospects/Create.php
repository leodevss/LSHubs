<?php

namespace App\Livewire\Dev\Prospeccao\Prospects;

use App\Models\Prospect;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Create extends Component
{
    public string $nomeNegocio = '';

    public string $segmento = 'outro';

    public string $cidade = '';

    public string $telefoneWhatsapp = '';

    public string $instagramHandle = '';

    public string $linkBioAtual = '';

    public bool $usaLinktree = false;

    public string $gancho = '';

    public function save()
    {
        $this->validate([
            'nomeNegocio' => ['required', 'string', 'max:255'],
            'segmento' => ['required', 'in:'.implode(',', array_keys(Prospect::segmentos()))],
            'cidade' => ['nullable', 'string', 'max:255'],
            'telefoneWhatsapp' => ['nullable', 'string', 'max:30'],
            'instagramHandle' => ['nullable', 'string', 'max:255'],
            'linkBioAtual' => ['nullable', 'url', 'max:255'],
            'gancho' => ['nullable', 'string', 'max:255'],
        ]);

        $prospect = Prospect::query()->create([
            'nome_negocio' => $this->nomeNegocio,
            'segmento' => $this->segmento,
            'cidade' => $this->cidade ?: null,
            'telefone_whatsapp' => $this->telefoneWhatsapp ?: null,
            'instagram_handle' => $this->instagramHandle ?: null,
            'link_bio_atual' => $this->linkBioAtual ?: null,
            'usa_linktree' => $this->usaLinktree,
            'gancho' => $this->gancho ?: null,
            'status' => 'novo',
            'temperatura' => 'frio',
        ]);

        return $this->redirectRoute('dev.prospeccao.prospects.show', $prospect, navigate: true);
    }

    public function render()
    {
        return view('livewire.dev.prospeccao.prospects.create');
    }
}
