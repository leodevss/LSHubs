<?php

namespace App\Livewire\Dev\Prospeccao\Prospects;

use App\Models\Prospect;
use App\Support\GooglePlacesClient;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.dev')]
class Buscar extends Component
{
    public string $segmento = 'salao';

    public string $cidade = '';

    /** @var array<int, array{place_id: string, nome: string, endereco: ?string, telefone: ?string, telefone_limpo: ?string, website: ?string, ja_cadastrado: bool}> */
    public array $resultados = [];

    public ?string $erro = null;

    public bool $jaBuscou = false;

    /** Termo de busca por segmento -- mais específico pro Google do que o rótulo curto usado nos selects. */
    private const TERMOS_BUSCA = [
        'salao' => 'salão de beleza',
        'barbearia' => 'barbearia',
        'esmalteria' => 'esmalteria manicure',
        'pet' => 'pet shop',
        'clinica' => 'clínica',
        'oficina' => 'oficina mecânica',
        'refrigeracao' => 'assistência técnica refrigeração ar condicionado',
        'loja' => 'loja',
        'outro' => 'comércio',
    ];

    public function buscar(): void
    {
        $this->validate(['cidade' => ['required', 'string', 'max:255']]);

        $this->erro = null;
        $this->resultados = [];
        $this->jaBuscou = true;

        try {
            $termo = self::TERMOS_BUSCA[$this->segmento] ?? $this->segmento;
            $encontrados = GooglePlacesClient::buscar($termo, $this->cidade);

            // Telefones já cadastrados (limpos, sem DDI) pra marcar duplicados
            // na hora, em vez de deixar importar o mesmo prospect duas vezes.
            $telefonesExistentes = Prospect::query()
                ->whereNotNull('telefone_whatsapp')
                ->pluck('telefone_whatsapp')
                ->map(fn ($t) => preg_replace('/\D+/', '', (string) $t))
                ->all();

            $this->resultados = collect($encontrados)->map(function (array $lugar) use ($telefonesExistentes) {
                $telefoneLimpo = $this->limparTelefone($lugar['telefone']);

                return [
                    ...$lugar,
                    'telefone_limpo' => $telefoneLimpo,
                    'ja_cadastrado' => $telefoneLimpo !== null && in_array($telefoneLimpo, $telefonesExistentes, true),
                ];
            })->all();
        } catch (Throwable $e) {
            $this->erro = $e->getMessage();
        }
    }

    private function limparTelefone(?string $telefone): ?string
    {
        if (! $telefone) {
            return null;
        }

        $digitos = preg_replace('/\D+/', '', $telefone);

        // Guardado sem o DDI 55 -- mesmo padrão do cadastro manual;
        // Prospect::linkWhatsapp() recoloca o 55 na hora de montar o link.
        if (str_starts_with($digitos, '55') && strlen($digitos) > 11) {
            $digitos = substr($digitos, 2);
        }

        return $digitos ?: null;
    }

    public function importar(string $placeId): void
    {
        $lugar = collect($this->resultados)->firstWhere('place_id', $placeId);

        if (! $lugar || $lugar['ja_cadastrado']) {
            return;
        }

        Prospect::query()->create([
            'nome_negocio' => $lugar['nome'],
            'segmento' => $this->segmento,
            'cidade' => $this->cidade,
            'telefone_whatsapp' => $lugar['telefone_limpo'],
            'link_bio_atual' => $lugar['website'],
            'observacoes' => $lugar['endereco'] ? "Endereço (Google): {$lugar['endereco']}" : null,
            'status' => 'novo',
            'temperatura' => 'frio',
        ]);

        $this->resultados = collect($this->resultados)
            ->map(fn ($r) => $r['place_id'] === $placeId ? [...$r, 'ja_cadastrado' => true] : $r)
            ->all();

        $this->dispatch('prospect-importado', mensagem: "\"{$lugar['nome']}\" importado.");
    }

    public function render()
    {
        return view('livewire.dev.prospeccao.prospects.buscar', [
            'segmentos' => Prospect::segmentos(),
        ]);
    }
}
