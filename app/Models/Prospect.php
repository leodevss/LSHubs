<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nome_negocio', 'segmento', 'cidade', 'telefone_whatsapp', 'instagram_handle', 'link_bio_atual',
    'usa_linktree', 'gancho', 'status', 'temperatura', 'observacoes',
    'data_ultimo_contato', 'data_proximo_followup',
])]
class Prospect extends Model
{
    private const ORDEM_TEMPERATURA = ['frio', 'morno', 'quente'];

    /** Status que, ao serem marcados, sobem a temperatura em um nível (nunca descem). */
    private const STATUS_ESQUENTAM = ['respondeu', 'interessado'];

    /**
     * Status que encerram o ciclo -- não faz sentido manter um follow-up
     * agendado. "sem_resposta" entra aqui também: sem isso, um prospect que
     * nunca responde ficava reaparecendo pra sempre na Fila do dia a cada 3
     * dias, porque só recusou/fechado paravam de agendar follow-up.
     */
    private const STATUS_SEM_FOLLOWUP = ['recusou', 'fechado', 'sem_resposta'];

    /** Exposto pra quem monta a mesma query de fora do model (Fila do dia). */
    public static function statusesSemFollowup(): array
    {
        return self::STATUS_SEM_FOLLOWUP;
    }

    protected function casts(): array
    {
        return [
            'usa_linktree' => 'boolean',
            'data_ultimo_contato' => 'date',
            'data_proximo_followup' => 'date',
        ];
    }

    public function interacoes(): HasMany
    {
        return $this->hasMany(Interacao::class)->latest('data');
    }

    public static function segmentos(): array
    {
        return [
            'salao' => 'Salão',
            'barbearia' => 'Barbearia',
            'esmalteria' => 'Esmalteria',
            'pet' => 'Pet',
            'clinica' => 'Clínica',
            'oficina' => 'Oficina',
            'refrigeracao' => 'Refrigeração',
            'loja' => 'Loja',
            'outro' => 'Outro',
        ];
    }

    public static function statuses(): array
    {
        return [
            'novo' => 'Novo',
            'abordado' => 'Abordado',
            'respondeu' => 'Respondeu',
            'interessado' => 'Interessado',
            'negociando' => 'Negociando',
            'fechado' => 'Fechado',
            'recusou' => 'Recusou',
            'sem_resposta' => 'Sem resposta',
        ];
    }

    public static function temperaturas(): array
    {
        return ['frio' => 'Frio', 'morno' => 'Morno', 'quente' => 'Quente'];
    }

    /**
     * Ganchos prontos pra quando o prospect chegou sem observação nenhuma
     * (import em massa, busca do Google) e não dá tempo de escrever uma
     * frase original na hora de abordar. Não são genéricos à toa -- são
     * lacunas que quase sempre existem em quem ainda não tem o Hub Digital
     * (é por isso que a pessoa é prospect), e dá pra confirmar batendo o
     * olho de 5 segundos no Instagram antes de marcar como abordado.
     */
    public static function sugestoesGancho(): array
    {
        return [
            'não tem nenhum link na bio, só a descrição',
            'o link da bio vai direto pro WhatsApp, sem catálogo nem agenda',
            'pra saber o preço tem que mandar mensagem perguntando',
            'o feed é bonito mas não tem nenhum jeito de agendar ou comprar direto por ali',
            'já têm o Linktree organizado, mas o botão de agendar ainda manda direto pro WhatsApp',
        ];
    }

    /**
     * Registra a abordagem manual como uma Interacao "enviada", marca o
     * contato de hoje e agenda o follow-up automático para daqui a 3 dias --
     * regra fixa do fluxo de prospecção (nunca envia nada, só registra).
     */
    public function marcarComoAbordado(?string $mensagem = null): void
    {
        $this->interacoes()->create([
            'canal' => 'whatsapp',
            'direcao' => 'enviada',
            'conteudo' => $mensagem,
            'data' => now(),
        ]);

        $this->update([
            'status' => 'abordado',
            'data_ultimo_contato' => now()->toDateString(),
            'data_proximo_followup' => now()->addDays(3)->toDateString(),
        ]);
    }

    /** "Adiar" na Fila do dia -- só empurra o próximo follow-up, sem mexer no status. */
    public function adiarFollowup(int $dias = 3): void
    {
        $this->update(['data_proximo_followup' => now()->addDays($dias)->toDateString()]);
    }

    /**
     * Aplica as regras de negócio de mudança de status: respondeu/interessado
     * sobem a temperatura um nível; recusou/fechado limpam o follow-up.
     *
     * Virar "abordado" por aqui (Ficha, Funil) precisa contar igual a marcar
     * abordado pela Fila do dia -- senão os contadores de "abordagens hoje"
     * do Dashboard ficam invisíveis pra quem muda o status por outro caminho
     * que não seja o botão da Fila.
     */
    public function atualizarStatus(string $status): void
    {
        if ($status === 'abordado' && $this->status !== 'abordado') {
            $this->marcarComoAbordado();

            return;
        }

        $updates = ['status' => $status];

        // Sair de "novo" direto pra qualquer outro status (ex.: clicar
        // "Recusou" ou "Não respondeu" na Fila sem passar por "Abordado"
        // primeiro, o atalho de descarte rápido) significa que a abordagem
        // aconteceu do mesmo jeito -- sem isso, esse prospect nunca aparece
        // nos contadores de abordagem do Dashboard, mesmo tendo sido
        // contatado de verdade.
        if ($this->status === 'novo' && $status !== 'novo') {
            $this->interacoes()->create([
                'canal' => 'whatsapp',
                'direcao' => 'enviada',
                'data' => now(),
            ]);
            $updates['data_ultimo_contato'] = now()->toDateString();
        }

        if (in_array($status, self::STATUS_ESQUENTAM, true)) {
            $updates['temperatura'] = $this->proximaTemperatura();
        }

        if (in_array($status, self::STATUS_SEM_FOLLOWUP, true)) {
            $updates['data_proximo_followup'] = null;
        }

        $this->update($updates);
    }

    private function proximaTemperatura(): string
    {
        $indiceAtual = array_search($this->temperatura, self::ORDEM_TEMPERATURA, true);
        $indiceAtual = $indiceAtual === false ? 0 : $indiceAtual;

        return self::ORDEM_TEMPERATURA[min($indiceAtual + 1, count(self::ORDEM_TEMPERATURA) - 1)];
    }

    /**
     * Monta o link https://wa.me com o telefone limpo (só dígitos, DDI 55
     * garantido) e a mensagem já urlencoded -- nunca dispara nada sozinho,
     * só devolve a URL pro usuário abrir e enviar manualmente.
     */
    public function linkWhatsapp(string $mensagem = ''): ?string
    {
        $telefone = preg_replace('/\D+/', '', (string) $this->telefone_whatsapp);

        if (! $telefone) {
            return null;
        }

        if (! str_starts_with($telefone, '55')) {
            $telefone = '55'.$telefone;
        }

        return 'https://wa.me/'.$telefone.($mensagem !== '' ? '?text='.rawurlencode($mensagem) : '');
    }

    public function linkInstagram(): ?string
    {
        $handle = ltrim((string) $this->instagram_handle, '@');

        return $handle !== '' ? 'https://instagram.com/'.$handle : null;
    }

    public function followupVencido(): bool
    {
        return $this->data_proximo_followup !== null && $this->data_proximo_followup->isPast();
    }

    /**
     * Mesmo critério da Fila do dia (novos limitados pela config + todos os
     * follow-ups vencidos), mas só a contagem -- usado pro badge da sidebar,
     * que roda em toda página do dev, não só na tela da Fila.
     */
    public static function filaDoDiaCount(): int
    {
        $limiteNovos = (int) config('prospeccao.fila_limite_novos');
        $novos = min(static::query()->where('status', 'novo')->count(), $limiteNovos);

        $vencidos = static::query()
            ->whereNotNull('data_proximo_followup')
            ->where('data_proximo_followup', '<=', now()->toDateString())
            ->whereNotIn('status', self::STATUS_SEM_FOLLOWUP)
            ->count();

        return $novos + $vencidos;
    }
}
