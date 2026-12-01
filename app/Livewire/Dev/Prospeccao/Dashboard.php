<?php

namespace App\Livewire\Dev\Prospeccao;

use App\Models\Interacao;
use App\Models\Prospect;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Dashboard extends Component
{
    public function render()
    {
        $hoje = now()->startOfDay();
        $inicioSemana = now()->startOfWeek();

        $abordagensHoje = Interacao::query()->where('direcao', 'enviada')->where('data', '>=', $hoje)->count();
        $abordagensSemana = Interacao::query()->where('direcao', 'enviada')->where('data', '>=', $inicioSemana)->count();
        $respostasHoje = Interacao::query()->where('direcao', 'recebida')->where('data', '>=', $hoje)->count();
        $respostasSemana = Interacao::query()->where('direcao', 'recebida')->where('data', '>=', $inicioSemana)->count();
        $interessadosSemana = Prospect::query()->where('status', 'interessado')->where('updated_at', '>=', $inicioSemana)->count();
        $fechadosSemana = Prospect::query()->where('status', 'fechado')->where('updated_at', '>=', $inicioSemana)->count();

        // Taxas são calculadas sobre o total histórico (não só a semana), já
        // que "abordado" é um estado, não um evento pontual como as Interacoes.
        $totalAbordados = Prospect::query()->where('status', '!=', 'novo')->count();
        $totalRespondidos = Prospect::query()->whereIn('status', ['respondeu', 'interessado', 'negociando', 'fechado'])->count();
        $totalFechados = Prospect::query()->where('status', 'fechado')->count();

        $taxaResposta = $totalAbordados > 0 ? $totalRespondidos / $totalAbordados : 0;
        $taxaConversao = $totalAbordados > 0 ? $totalFechados / $totalAbordados : 0;

        // Contagem geral por status (histórico completo, não só a semana) --
        // é a pergunta mais direta que existe ("quantos já abordei, quantos
        // recusaram, quantos ainda tão novos") e antes só dava pra responder
        // rolando as 8 colunas do Funil uma por uma.
        $porStatusContagem = Prospect::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $porStatus = collect(Prospect::statuses())->map(fn (string $label, string $status) => [
            'status' => $status,
            'label' => $label,
            'total' => $porStatusContagem->get($status, 0),
        ])->values();

        $desde = now()->subDays(13)->startOfDay();
        $porDia = Interacao::query()
            ->where('direcao', 'enviada')
            ->where('data', '>=', $desde)
            ->get()
            ->groupBy(fn (Interacao $interacao) => $interacao->data->toDateString());

        $grafico = collect(range(13, 0))->map(function (int $diasAtras) use ($porDia) {
            $dia = now()->subDays($diasAtras);

            return [
                'label' => $dia->format('d/m'),
                'total' => $porDia->get($dia->toDateString())?->count() ?? 0,
            ];
        });

        return view('livewire.dev.prospeccao.dashboard', [
            'metaDiaria' => (int) config('prospeccao.meta_diaria'),
            'abordagensHoje' => $abordagensHoje,
            'abordagensSemana' => $abordagensSemana,
            'respostasHoje' => $respostasHoje,
            'respostasSemana' => $respostasSemana,
            'interessadosSemana' => $interessadosSemana,
            'fechadosSemana' => $fechadosSemana,
            'taxaResposta' => $taxaResposta,
            'taxaConversao' => $taxaConversao,
            'grafico' => $grafico,
            'maiorDia' => max(1, $grafico->max('total')),
            'porStatus' => $porStatus,
            'totalProspects' => (int) $porStatusContagem->sum(),
            'totalJaContatado' => $totalAbordados,
        ]);
    }
}
