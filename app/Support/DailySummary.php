<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ServiceOrder;
use App\Models\Tenant;

/**
 * Resumo do dia que o Léo manda pro lojista às 7h no WhatsApp: agenda,
 * o que vence hoje, o que está atrasado, pedidos e OS abertas. Montado
 * direto do banco (sem IA). Precisa do TenantContext da loja já setado.
 */
class DailySummary
{
    /** Tem algo pra contar hoje? Dia sem nada (agenda vazia, nada vencendo/atrasado, sem pedido/OS) não manda mensagem. */
    public static function hasNews(Tenant $tenant): bool
    {
        return ! self::lines($tenant)[1];
    }

    public static function build(Tenant $tenant): string
    {
        $weekday = ucfirst(now()->setTimezone('America/Sao_Paulo')->locale('pt_BR')->isoFormat('dddd, D [de] MMMM'));
        $owner = $tenant->users()->where('type', 'admin')->value('name') ?: $tenant->name;
        [$lines, $nothing] = self::lines($tenant);

        $text = 'Bom dia, '.WhatsAppVoice::firstName($owner).'! Aqui é o Léo, seu assistente no LSHubs.'."\n\n"
            .'Resumo de hoje, '.$weekday.':'."\n\n"
            .($lines ? implode("\n", $lines) : 'Tudo tranquilo por aqui.');

        if ($nothing && $lines) {
            $text .= "\n\nNada pendente. Bom trabalho!";
        }

        return $text."\n\n".'Pra ver os detalhes ou me pedir algo: '.$tenant->publicUrl('admin.leo');
    }

    /** @return array{0: array<int, string>, 1: bool} as linhas do resumo e se o dia está vazio */
    private static function lines(Tenant $tenant): array
    {
        $fmt = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');
        $today = now('America/Sao_Paulo')->toDateString();
        $lines = [];
        $nothing = true;

        if ($tenant->hasModule('scheduling')) {
            $appointments = Appointment::query()->with(['customer', 'service'])->where('status', 'confirmed')
                ->whereDate('starts_at', $today)->orderBy('starts_at')->get();
            if ($appointments->isNotEmpty()) {
                $nothing = false;
                $confirmed = $appointments->whereNotNull('customer_confirmed_at')->count();
                $lines[] = '*Agenda de hoje:* '.$appointments->count().' '.($appointments->count() === 1 ? 'horário' : 'horários')
                    .($confirmed ? " ({$confirmed} confirmado".($confirmed > 1 ? 's' : '').' pelo cliente)' : '');
                foreach ($appointments->take(6) as $a) {
                    $lines[] = '• '.$a->starts_at->format('H:i').' · '.WhatsAppVoice::firstName((string) $a->customer?->name).($a->service ? ' · '.$a->service->name : '');
                }
                if ($appointments->count() > 6) {
                    $lines[] = '• e mais '.($appointments->count() - 6).'...';
                }
            } else {
                $lines[] = '*Agenda de hoje:* nenhum horário marcado.';
            }
        }

        if ($tenant->hasModule('invoicing')) {
            $dueToday = Invoice::query()->where('status', 'pendente')->whereDate('due_date', $today)->get();
            $late = Invoice::query()->with('customer')->where(fn ($q) => $q->where('status', 'atrasado')
                ->orWhere(fn ($q) => $q->where('status', 'pendente')->whereDate('due_date', '<', $today)))->get();
            if ($dueToday->isNotEmpty()) {
                $nothing = false;
                $lines[] = '*Vencem hoje:* '.$dueToday->count().' '.($dueToday->count() === 1 ? 'cobrança' : 'cobranças').', '.$fmt($dueToday->sum('amount'));
            }
            if ($late->isNotEmpty()) {
                $nothing = false;
                $names = $late->unique('customer_id')->take(3)->map(fn ($i) => WhatsAppVoice::firstName((string) $i->customer?->name))->implode(', ');
                $lines[] = '*Atrasadas:* '.$late->count().' '.($late->count() === 1 ? 'cobrança' : 'cobranças').', '.$fmt($late->sum('amount')).($names ? " ({$names}".($late->unique('customer_id')->count() > 3 ? '...' : '').')' : '');
            }
        }

        if ($tenant->hasModule('catalog')) {
            $orders = Order::query()->whereIn('status', ['novo', 'preparando', 'pronto'])->count();
            if ($orders) {
                $nothing = false;
                $lines[] = '*Pedidos pra entregar:* '.$orders;
            }
        }

        if ($tenant->hasModule('service_orders')) {
            $os = ServiceOrder::query()->whereIn('status', ['aberta', 'em_andamento'])->count();
            if ($os) {
                $nothing = false;
                $lines[] = '*Ordens de serviço abertas:* '.$os;
            }
        }

        return [$lines, $nothing];
    }
}
