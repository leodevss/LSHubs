<?php

namespace App\Support;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Regras de marcar horário, iguais pra tela de agendamento do Hub e pro
 * Léo: horário ainda livre, cliente pelo CPF (com limite de tentativas),
 * cria o agendamento e manda a confirmação no WhatsApp do cliente.
 */
class AppointmentBooking
{
    public static function isFree(Service $service, Professional $professional, Carbon $start): bool
    {
        if ($start->lt(now())) {
            return false;
        }

        $end = $start->copy()->addMinutes($service->duration_minutes);

        return ! Appointment::query()
            ->where('professional_id', $professional->id)
            ->where('status', 'confirmed')
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();
    }

    /**
     * Cliente desta loja pelo CPF. Devolve null se não existe e uma mensagem
     * de erro (string) se o CPF é inválido ou passou do limite de tentativas
     * -- CPF não é segredo, então achar a conta por ele precisa de freio.
     */
    public static function findByCpf(string $rawCpf): Customer|string|null
    {
        $cpf = preg_replace('/\D/', '', $rawCpf);

        if (strlen($cpf) !== 11) {
            return 'CPF deve ter 11 dígitos.';
        }

        $key = 'portal-scheduling-cpf:'.$cpf.'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return 'Muitas tentativas. Tente novamente em alguns minutos.';
        }
        RateLimiter::hit($key, 60);

        $customer = Customer::query()->where('tenant_id', TenantContext::current()->id)->where('cpf', $cpf)->first();
        if ($customer) {
            RateLimiter::clear($key);
        }

        return $customer;
    }

    /** Cria o agendamento e manda a confirmação no WhatsApp (se o cliente tem telefone). */
    public static function book(Customer $customer, Service $service, Professional $professional, Carbon $start): Appointment
    {
        $appointment = Appointment::query()->create([
            'customer_id' => $customer->id,
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes($service->duration_minutes),
            'status' => 'confirmed',
        ]);

        \App\Models\AdminNotification::notify('appointment',
            'Horário marcado: '.WhatsAppVoice::firstName((string) $customer->name),
            $service->name.' com '.$professional->name.', '.$start->format('d/m \à\s H:i'),
            route('admin.appointments.index', [], false));

        if ($customer->phone) {
            $tenant = TenantContext::current();
            SendWhatsAppMessage::dispatch($tenant, $customer->phone, $tenant->renderAppointmentConfirmationMessage([
                'nome' => $customer->name,
                'servico' => $service->name,
                'profissional' => $professional->name,
                'data' => $start->format('d/m'),
                'hora' => $start->format('H:i'),
            ]));
        }

        return $appointment;
    }
}
