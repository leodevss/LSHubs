<?php

namespace App\Livewire\Dev\Prospeccao\Templates;

use App\Models\MessageTemplate;
use App\Models\Prospect;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Create extends Component
{
    public string $titulo = '';

    public string $tipo = 'abordagem';

    public string $segmento = '';

    public string $corpo = '';

    public int $ordem = 1;

    public function mount(): void
    {
        $tipo = (string) request()->query('tipo');

        if (array_key_exists($tipo, MessageTemplate::tipos())) {
            $this->tipo = $tipo;
        }
    }

    public function save()
    {
        $this->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'tipo' => ['required', 'in:'.implode(',', array_keys(MessageTemplate::tipos()))],
            'segmento' => ['nullable', 'in:'.implode(',', array_keys(Prospect::segmentos()))],
            'corpo' => ['required', 'string'],
            'ordem' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        MessageTemplate::query()->create([
            'titulo' => $this->titulo,
            'tipo' => $this->tipo,
            'segmento' => $this->segmento ?: null,
            'corpo' => $this->corpo,
            'ordem' => $this->ordem,
        ]);

        return $this->redirectRoute('dev.prospeccao.templates.index', ['tipo' => $this->tipo], navigate: true);
    }

    public function render()
    {
        return view('livewire.dev.prospeccao.templates.create');
    }
}
