<?php

namespace App\Livewire\Dev\Prospeccao\Prospects;

use App\Models\Prospect;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.dev')]
class Importar extends Component
{
    use WithFileUploads;

    /** Pending upload, not yet processed. */
    public $arquivo = null;

    public ?int $importados = null;

    public ?int $ignorados = null;

    /**
     * Espera um CSV com cabeçalho: nome, telefone, instagram, cidade,
     * segmento. Linhas sem "nome" são ignoradas; segmento desconhecido cai em
     * "outro" em vez de travar a importação inteira.
     */
    public function importar(): void
    {
        $this->validate(['arquivo' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $linhas = array_map('str_getcsv', file($this->arquivo->getRealPath()));
        $cabecalho = array_map(fn ($coluna) => strtolower(trim((string) $coluna)), array_shift($linhas) ?? []);

        $segmentosValidos = array_keys(Prospect::segmentos());
        $importados = 0;
        $ignorados = 0;

        foreach ($linhas as $linha) {
            if (empty(array_filter($linha))) {
                continue;
            }

            $registro = array_combine($cabecalho, array_pad($linha, count($cabecalho), null));
            $nome = trim((string) ($registro['nome'] ?? ''));

            if ($nome === '') {
                $ignorados++;

                continue;
            }

            $segmento = strtolower(trim((string) ($registro['segmento'] ?? '')));

            Prospect::query()->create([
                'nome_negocio' => $nome,
                'telefone_whatsapp' => trim((string) ($registro['telefone'] ?? '')) ?: null,
                'instagram_handle' => trim((string) ($registro['instagram'] ?? '')) ?: null,
                'cidade' => trim((string) ($registro['cidade'] ?? '')) ?: null,
                'segmento' => in_array($segmento, $segmentosValidos, true) ? $segmento : 'outro',
                'status' => 'novo',
                'temperatura' => 'frio',
            ]);

            $importados++;
        }

        $this->importados = $importados;
        $this->ignorados = $ignorados;
        $this->arquivo = null;
    }

    public function render()
    {
        return view('livewire.dev.prospeccao.prospects.importar');
    }
}
