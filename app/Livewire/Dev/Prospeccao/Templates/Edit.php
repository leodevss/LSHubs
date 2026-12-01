<?php

namespace App\Livewire\Dev\Prospeccao\Templates;

use App\Models\MessageTemplate;
use App\Models\Prospect;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Edit extends Component
{
    public MessageTemplate $template;

    public string $titulo = '';

    public string $tipo = 'abordagem';

    public string $segmento = '';

    public string $corpo = '';

    public int $ordem = 1;

    public function mount(MessageTemplate $template): void
    {
        $this->template = $template;
        $this->titulo = $template->titulo;
        $this->tipo = $template->tipo;
        $this->segmento = $template->segmento ?? '';
        $this->corpo = $template->corpo;
        $this->ordem = $template->ordem;
    }

    public function save(): void
    {
        $this->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'tipo' => ['required', 'in:'.implode(',', array_keys(MessageTemplate::tipos()))],
            'segmento' => ['nullable', 'in:'.implode(',', array_keys(Prospect::segmentos()))],
            'corpo' => ['required', 'string'],
            'ordem' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $this->template->update([
            'titulo' => $this->titulo,
            'tipo' => $this->tipo,
            'segmento' => $this->segmento ?: null,
            'corpo' => $this->corpo,
            'ordem' => $this->ordem,
        ]);

        $this->dispatch('template-saved');
    }

    public function excluir()
    {
        $tipo = $this->template->tipo;
        $this->template->delete();

        return $this->redirectRoute('dev.prospeccao.templates.index', ['tipo' => $tipo], navigate: true);
    }

    public function render()
    {
        return view('livewire.dev.prospeccao.templates.edit');
    }
}
