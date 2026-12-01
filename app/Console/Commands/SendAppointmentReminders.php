<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Support\TenantContext;
use App\Support\WhatsAppNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-appointment-reminders')]
#[Description('Lembra no WhatsApp os clientes com horário amanhã, com link pra confirmar presença ou remarcar.')]
class SendAppointmentReminders extends Command
{
    public function handle(WhatsAppNotifier $notifier): void
    {
        TenantContext::runWithoutTenant(function () use ($notifier) {
            $appointments = Appointment::query()
                ->with(['tenant', 'customer', 'service', 'professional'])
                ->where('status', 'confirmed')
                ->whereDate('starts_at', now()->addDay()->toDateString())
                ->whereNull('reminder_sent_at')
                ->orderBy('starts_at')
                ->get();

            $sent = 0;
            foreach ($appointments as $appointment) {
                $tenant = $appointment->tenant;
                $customer = $appointment->customer;

                if (! $tenant || ! $tenant->appointment_reminders_enabled || ! $tenant->hasModule('scheduling') || ! $customer?->phone) {
                    continue;
                }

                $notifier->send($tenant, $customer->phone, $tenant->renderAppointmentReminderMessage([
                    'nome' => $customer->name,
                    'servico' => $appointment->service?->name ?? 'atendimento',
                    'profissional' => $appointment->professional?->name ?? 'a gente',
                    'data' => ucfirst($appointment->starts_at->locale('pt_BR')->isoFormat('dddd, DD/MM')),
                    'hora' => $appointment->starts_at->format('H:i'),
                    'link' => $appointment->respondUrl($tenant),
                ]));

                $appointment->update(['reminder_sent_at' => now()]);
                $sent++;

                // Espaçado de propósito: rajada de mensagens faz o WhatsApp marcar o número como robô.
                if (! app()->runningUnitTests()) {
                    sleep(random_int(4, 12));
                }
            }

            $this->info("{$sent} lembrete(s) de horário enviado(s).");
        });
    }
}
