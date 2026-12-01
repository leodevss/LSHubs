<?php

namespace App\Livewire\Dev\Prospeccao\Templates;

use App\Models\MessageTemplate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.dev')]
class Index extends Component
{
    #[Url]
    public string $tipo = 'abordagem';

    public function excluir(int $templateId): void
    {
        MessageTemplate::query()->findOrFail($templateId)->delete();
    }

    public function render()
    {
        return view('livewire.dev.prospeccao.templates.index', [
            // Agrupa por segmento e respeita a ordem da sequência, pra uma
            // sequência de abordagem (pergunta -> pitch) aparecer junta e
            // na ordem certa, em vez de embaralhada por ordem alfabética.
            'templates' => MessageTemplate::query()->where('tipo', $this->tipo)
                ->orderByRaw('segmento IS NULL, segmento')
                ->orderBy('ordem')
                ->orderBy('titulo')
                ->get(),
        ]);
    }
}
