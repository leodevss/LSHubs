<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ServiceOrder;
use App\Models\Tenant;

/**
 * Perguntas do cliente final sobre os PRÓPRIOS dados no chat do Hub
 * ("qual foi a última fatura que paguei?", "meu pedido saiu?").
 *
 * O Gemini só escolhe QUAL função chamar (function calling). A consulta e a
 * resposta em texto são feitas aqui -- valores, datas e descrições nunca vão
 * pro Google. Pro histórico da IA vai só o summary() ("mostrei o último
 * pagamento"), o suficiente pra conversa continuar com sentido.
 */
class CustomerDataAnswers
{
    /** @return array<string, array{description: string, parameters?: array, summary: string}> */
    public static function catalog(Tenant $tenant): array
    {
        return array_filter([
            'cobrancas_em_aberto' => $tenant->hasModule('invoicing') ? [
                'description' => 'Cobranças/boletos/faturas do cliente que ainda NÃO foram pagas (em aberto, pendentes, atrasadas, quanto ele deve, 2ª via).',
                'summary' => 'as cobranças em aberto',
            ] : null,
            'ultimo_pagamento' => $tenant->hasModule('invoicing') ? [
                'description' => 'A última fatura/cobrança que o cliente PAGOU (valor, data do pagamento, referente a quê).',
                'summary' => 'o último pagamento',
            ] : null,
            'historico_pagamentos' => $tenant->hasModule('invoicing') ? [
                'description' => 'Lista das faturas que o cliente já pagou (histórico, comprovantes, quanto já pagou).',
                'parameters' => ['type' => 'object', 'properties' => ['quantidade' => ['type' => 'integer', 'description' => 'Quantas mostrar (1 a 12). Padrão 5.']]],
                'summary' => 'o histórico de pagamentos',
            ] : null,
            'proxima_cobranca' => $tenant->hasModule('invoicing') ? [
                'description' => 'A próxima cobrança a vencer do cliente (quando vence, quanto é).',
                'summary' => 'a próxima cobrança',
            ] : null,
            'contrato' => $tenant->hasModule('contract') ? [
                'description' => 'Contrato do cliente: início, término, quanto tempo falta, mensalidade.',
                'summary' => 'os dados do contrato',
            ] : null,
            'meus_agendamentos' => $tenant->hasModule('scheduling') ? [
                'description' => 'Horários/agendamentos marcados do cliente (próximo horário, quando é).',
                'summary' => 'os horários marcados',
            ] : null,
            'meus_pedidos' => $tenant->hasModule('catalog') ? [
                'description' => 'Pedidos/compras do cliente no catálogo e a situação de cada um (saiu, está pronto, foi entregue).',
                'summary' => 'os pedidos',
            ] : null,
            'ordens_de_servico' => $tenant->hasModule('service_orders') ? [
                'description' => 'Serviços/ordens de serviço do cliente e a situação (aberta, em andamento, concluída).',
                'summary' => 'as ordens de serviço',
            ] : null,
            'identificar_cliente' => [
                'description' => 'O cliente quer se identificar / diz que já é cliente / quer ver os dados da conta dele, sem pedir algo específico.',
                'summary' => 'que você foi identificado',
            ],
        ]);
    }

    /** Declarações pro function calling do Gemini. */
    public static function declarations(Tenant $tenant): array
    {
        return collect(self::catalog($tenant))
            ->map(fn (array $f, string $name) => array_filter([
                'name' => $name,
                // Sem isso a IA chamava "contrato"/"cobranças" em dúvida geral
                // ("tem multa no contrato?") e o chat pedia CPF à toa.
                'description' => $f['description'].' Só quando o cliente pede um dado DELE (ex.: "minha fatura", "meu contrato"). NÃO use pra dúvidas gerais de como funciona, preço, taxa, multa ou regra.',
                'parameters' => $f['parameters'] ?? null,
            ]))
            ->values()
            ->all();
    }

    public static function exists(Tenant $tenant, string $name): bool
    {
        return array_key_exists($name, self::catalog($tenant));
    }

    /** O que vai pro histórico da IA no lugar dos dados. */
    public static function summary(Tenant $tenant, string $name): string
    {
        $what = self::catalog($tenant)[$name]['summary'] ?? 'os dados';

        return "[Mostrei ao cliente {$what} dele na tela, direto do sistema. Os valores não aparecem aqui por privacidade.]";
    }

    /**
     * @return array{text: string, rows: array<int, array{title: string, detail?: string, value?: string, badge?: string, tone?: string, url?: string}>}
     */
    public static function answer(string $name, array $args, Customer $customer): array
    {
        return match ($name) {
            'cobrancas_em_aberto' => self::openInvoices($customer),
            'ultimo_pagamento' => self::lastPayment($customer),
            'historico_pagamentos' => self::paymentHistory($customer, (int) ($args['quantidade'] ?? 5)),
            'proxima_cobranca' => self::nextInvoice($customer),
            'contrato' => self::contract($customer),
            'meus_agendamentos' => self::appointments($customer),
            'meus_pedidos' => self::orders($customer),
            'ordens_de_servico' => self::serviceOrders($customer),
            default => ['text' => 'Pronto! Pode me perguntar sobre suas cobranças, pagamentos'.(TenantContext::current()->hasModule('scheduling') ? ', horários' : '').' ou qualquer outra coisa.', 'rows' => []],
        };
    }

    private static function money(mixed $value): string
    {
        return 'R$ '.number_format((float) $value, 2, ',', '.');
    }

    private static function invoiceRow(Invoice $invoice): array
    {
        $paid = $invoice->status === 'pago';

        return array_filter([
            'title' => self::money($invoice->amount),
            'detail' => trim(($paid
                ? 'Paga em '.($invoice->paid_at ?? $invoice->due_date)?->format('d/m/Y')
                : 'Vence '.$invoice->due_date?->format('d/m/Y'))
                .($invoice->installmentLabel() ? ' · '.$invoice->installmentLabel() : '')
                .($invoice->description ? ' · '.$invoice->description : '')),
            'badge' => match ($invoice->status) {
                'pago' => 'Paga', 'atrasado' => 'Atrasada', default => 'Pagar'
            },
            'tone' => match ($invoice->status) {
                'pago' => 'green', 'atrasado' => 'red', default => 'amber'
            },
            'url' => $paid ? null : $invoice->paymentLinkUrl(),
        ]);
    }

    private static function openInvoices(Customer $customer): array
    {
        $open = Invoice::query()->where('customer_id', $customer->id)
            ->whereIn('status', ['pendente', 'atrasado'])->orderBy('due_date')->get();

        if ($open->isEmpty()) {
            return ['text' => 'Você não tem nenhuma cobrança em aberto. Tudo em dia! Quer ver seu último pagamento?', 'rows' => []];
        }

        $late = $open->where('status', 'atrasado')->count();
        $text = 'Você tem **'.$open->count().' cobrança(s) em aberto**, somando **'.self::money($open->sum('amount')).'**.';
        $text .= $late ? " {$late} já está(ão) atrasada(s)." : ' A próxima vence em **'.$open->first()->due_date->format('d/m/Y').'**.';
        $text .= ' É só tocar na cobrança pra pagar.';

        return ['text' => $text, 'rows' => $open->take(6)->map(fn ($i) => self::invoiceRow($i))->all()];
    }

    private static function lastPayment(Customer $customer): array
    {
        $last = Invoice::query()->where('customer_id', $customer->id)->where('status', 'pago')
            ->orderByRaw('COALESCE(paid_at, due_date) DESC')->first();

        if (! $last) {
            return ['text' => 'Ainda não encontrei nenhum pagamento seu registrado aqui. Quer ver se tem alguma cobrança em aberto?', 'rows' => []];
        }

        $when = ($last->paid_at ?? $last->due_date)->format('d/m/Y');
        $text = 'Sua última fatura paga foi de **'.self::money($last->amount).'**'
            .($last->description ? " ({$last->description})" : '')
            .", paga em **{$when}**."
            .($last->installmentLabel() ? ' Era a '.mb_strtolower($last->installmentLabel()).'.' : '')
            .' Quer ver o histórico completo?';

        return ['text' => $text, 'rows' => [self::invoiceRow($last)]];
    }

    private static function paymentHistory(Customer $customer, int $limit): array
    {
        $limit = max(1, min(12, $limit ?: 5));
        $paid = Invoice::query()->where('customer_id', $customer->id)->where('status', 'pago')
            ->orderByRaw('COALESCE(paid_at, due_date) DESC')->limit($limit)->get();

        if ($paid->isEmpty()) {
            return ['text' => 'Ainda não tem nenhum pagamento registrado no seu nome.', 'rows' => []];
        }

        $total = Invoice::query()->where('customer_id', $customer->id)->where('status', 'pago')->sum('amount');

        return [
            'text' => 'Aqui estão seus últimos **'.$paid->count().' pagamento(s)**. No total, você já pagou **'.self::money($total).'** com a gente.',
            'rows' => $paid->map(fn ($i) => self::invoiceRow($i))->all(),
        ];
    }

    private static function nextInvoice(Customer $customer): array
    {
        $next = Invoice::query()->where('customer_id', $customer->id)->whereIn('status', ['pendente', 'atrasado'])
            ->orderBy('due_date')->first();

        if (! $next) {
            return ['text' => 'Você não tem nenhuma cobrança pra vencer agora. Tudo em dia!', 'rows' => []];
        }

        $text = $next->status === 'atrasado'
            ? 'Você tem uma cobrança de **'.self::money($next->amount).'** que venceu em **'.$next->due_date->format('d/m/Y').'** e ainda está em aberto. Dá pra pagar agora mesmo por aqui:'
            : 'Sua próxima cobrança é de **'.self::money($next->amount).'** e vence em **'.$next->due_date->format('d/m/Y').'**.';

        return ['text' => $text, 'rows' => [self::invoiceRow($next)]];
    }

    private static function contract(Customer $customer): array
    {
        if (! $customer->contract_ends_at && ! $customer->contract_started_at) {
            return ['text' => 'Não encontrei um contrato com datas cadastradas pra você. Se achar que é engano, fala com a gente pelo WhatsApp.', 'rows' => []];
        }

        $days = $customer->contractDaysRemaining();
        $text = match (true) {
            $days === null => 'Seu contrato começou em **'.$customer->contract_started_at->format('d/m/Y').'** e não tem data de término cadastrada.',
            $days >= 0 => 'Faltam **'.$days.' dia(s)** de contrato — ele vai até **'.$customer->contract_ends_at->format('d/m/Y').'**.',
            default => 'Seu contrato terminou em **'.$customer->contract_ends_at->format('d/m/Y').'** (há '.abs($days).' dia(s)). Quer renovar? Fala com a gente.',
        };

        if ($customer->contract_monthly_value) {
            $text .= ' A mensalidade é de **'.self::money($customer->contract_monthly_value).'**.';
        }

        return ['text' => $text, 'rows' => []];
    }

    private static function appointments(Customer $customer): array
    {
        $upcoming = Appointment::query()->with(['service', 'professional'])->where('customer_id', $customer->id)
            ->where('status', 'confirmed')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get();

        if ($upcoming->isEmpty()) {
            $last = Appointment::query()->with('service')->where('customer_id', $customer->id)
                ->where('status', 'confirmed')->where('starts_at', '<', now())->latest('starts_at')->first();

            return ['text' => 'Você não tem nenhum horário marcado daqui pra frente.'
                .($last ? ' O último foi em **'.$last->starts_at->format('d/m/Y').'**'.($last->service ? " ({$last->service->name})" : '').'.' : '')
                .' Quer marcar um? [[agendar]]', 'rows' => []];
        }

        $first = $upcoming->first();
        $text = 'Seu próximo horário é **'.$first->starts_at->locale('pt_BR')->isoFormat('dddd, D/MM [às] HH:mm').'**'
            .($first->service ? " — {$first->service->name}" : '')
            .($first->professional ? " com {$first->professional->name}" : '').'.';

        return ['text' => $text, 'rows' => $upcoming->count() > 1 ? $upcoming->map(fn ($a) => array_filter([
            'title' => $a->starts_at->format('d/m H:i'),
            'detail' => trim(($a->service?->name ?? '').($a->professional ? ' · '.$a->professional->name : '')),
        ]))->all() : []];
    }

    private static function orders(Customer $customer): array
    {
        $orders = Order::query()->where('customer_id', $customer->id)->latest()->limit(5)->get();
        $labels = ['novo' => 'Recebido', 'preparando' => 'Preparando', 'pronto' => 'Pronto', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado'];

        if ($orders->isEmpty()) {
            return ['text' => 'Não encontrei nenhum pedido seu. Quer dar uma olhada no catálogo? [[catalogo]]', 'rows' => []];
        }

        $last = $orders->first();

        return [
            'text' => 'Seu último pedido (#'.$last->id.', de '.$last->created_at->format('d/m').') está: **'.mb_strtolower($labels[$last->status] ?? $last->status).'**.',
            'rows' => $orders->map(fn ($o) => [
                'title' => '#'.$o->id.' · '.self::money($o->total_amount),
                'detail' => $o->created_at->format('d/m/Y'),
                'badge' => $labels[$o->status] ?? $o->status,
                'tone' => match ($o->status) {
                    'entregue' => 'green', 'cancelado' => 'red', default => 'amber'
                },
            ])->all(),
        ];
    }

    private static function serviceOrders(Customer $customer): array
    {
        $orders = ServiceOrder::query()->where('customer_id', $customer->id)->latest()->limit(5)->get();
        $labels = ['aberta' => 'Aberta', 'em_andamento' => 'Em andamento', 'concluida' => 'Concluída', 'cancelada' => 'Cancelada'];

        if ($orders->isEmpty()) {
            return ['text' => 'Não encontrei nenhuma ordem de serviço no seu nome.', 'rows' => []];
        }

        $last = $orders->first();

        return [
            'text' => 'Seu serviço mais recente'.($last->description ? ' ('.mb_strimwidth($last->description, 0, 60, '…').')' : '').' está **'.mb_strtolower($labels[$last->status] ?? $last->status).'**.',
            'rows' => $orders->map(fn ($o) => array_filter([
                'title' => mb_strimwidth($o->description ?: 'Serviço #'.$o->id, 0, 50, '…'),
                'detail' => ($o->completed_at ? 'Concluído em '.$o->completed_at->format('d/m/Y') : 'Aberto em '.$o->created_at->format('d/m/Y')).($o->value ? ' · '.self::money($o->value) : ''),
                'badge' => $labels[$o->status] ?? $o->status,
                'tone' => match ($o->status) {
                    'concluida' => 'green', 'cancelada' => 'red', default => 'amber'
                },
            ]))->all(),
        ];
    }
}
