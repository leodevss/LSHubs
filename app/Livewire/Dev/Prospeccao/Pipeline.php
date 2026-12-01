<?php

namespace App\Livewire\Dev\Prospeccao;

use App\Models\Prospect;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Pipeline extends Component
{
    /**
     * Move um prospect direto pra outra coluna do funil -- passa pelo mesmo
     * atualizarStatus() da ficha, então as regras de negócio (temperatura
     * sobe, follow-up limpa em status terminal) valem igual aqui.
     */
    public function mover(int $prospectId, string $status): void
    {
        if (! array_key_exists($status, Prospect::statuses())) {
            return;
        }

        Prospect::query()->findOrFail($prospectId)->atualizarStatus($status);
    }

    public function render()
    {
        $porStatus = Prospect::query()->latest('updated_at')->get()->groupBy('status');

        $colunas = collect(Prospect::statuses())->map(fn (string $label, string $status) => [
            'status' => $status,
            'label' => $label,
            'prospects' => $porStatus->get($status, collect()),
        ]);

        return view('livewire.dev.prospeccao.pipeline', [
            'colunas' => $colunas,
        ]);
    }
}
