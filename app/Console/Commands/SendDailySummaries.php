<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Support\DailySummary;
use App\Support\TenantContext;
use App\Support\WhatsAppNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-daily-summaries')]
#[Description('Manda o resumo do dia (agenda, cobranças, pedidos) no WhatsApp do lojista que ligou essa opção.')]
class SendDailySummaries extends Command
{
    public function handle(WhatsAppNotifier $notifier): void
    {
        $tenants = TenantContext::runWithoutTenant(fn () => Tenant::query()
            ->where('daily_summary_enabled', true)->whereNotNull('daily_summary_phone')->get());

        $sent = 0;
        $skipped = 0;
        foreach ($tenants as $tenant) {
            if (! $tenant->hasActiveAccess()) {
                continue;
            }

            TenantContext::set($tenant);
            // Dia sem nada pra contar: não manda (mensagem vazia todo dia vira ruído que o lojista ignora).
            if (! DailySummary::hasNews($tenant)) {
                $skipped++;

                continue;
            }
            $notifier->send($tenant, (string) $tenant->daily_summary_phone, DailySummary::build($tenant));
            $sent++;

            if (! app()->runningUnitTests()) {
                sleep(random_int(3, 8));
            }
        }

        $this->info("{$sent} resumo(s) do dia enviado(s), {$skipped} sem novidade (não enviado).");
    }
}
