<?php

namespace App\Livewire\Dev\Prospeccao;

use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Guia de referência pra abordagem presencial (porta a porta) -- diferente
 * dos Templates (que são texto pra copiar e mandar no WhatsApp), isso é um
 * roteiro pra consultar no celular antes/durante a visita. Conteúdo fixo,
 * sem estado -- só existe como componente pra herdar o layout dev.
 */
#[Layout('layouts.dev')]
class RoteiroPresencial extends Component
{
    public function render()
    {
        return view('livewire.dev.prospeccao.roteiro-presencial');
    }
}
