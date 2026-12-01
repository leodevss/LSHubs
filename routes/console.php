<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:send-invoice-reminders')->timezone('America/Sao_Paulo')->dailyAt('09:00'); // antes rodava 08:00 UTC = 5h no Brasil
// Horário de Brasília (o app roda em UTC).
Schedule::command('app:send-daily-summaries')->timezone('America/Sao_Paulo')->dailyAt('07:00');
Schedule::command('app:send-appointment-reminders')->timezone('America/Sao_Paulo')->dailyAt('10:00');
Schedule::command('app:backup-database')->dailyAt('03:00');

// LGPD: apaga histórico de chat do Hub com mais de 90 dias (HubChatMessage).
Schedule::command('model:prune', ['--model' => [\App\Models\HubChatMessage::class]])->dailyAt('03:30');

// Drains the queue (WhatsApp notification jobs) every minute via the same
// cron already running schedule:run -- no supervisor/systemd worker needed.
// --stop-when-empty makes each run exit as soon as the queue is drained
// instead of idling, and --max-time is a safety net so a run never overlaps
// past the next minute's tick even if withoutOverlapping somehow failed.
Schedule::command('queue:work --queue=default --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();
