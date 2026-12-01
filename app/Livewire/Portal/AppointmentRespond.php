<?php

namespace App\Livewire\Portal;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Appointment;
use App\Support\HubTheme;
use App\Support\TenantContext;
use App\Support\WhatsAppVoice;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Link do lembrete da véspera: o cliente confirma presença ou desmarca pra
 * escolher outro horário. Sem login -- o link é assinado (Appointment::respondToken).
 */
#[Layout('layouts.portal')]
class AppointmentRespond extends Component
{
    #[Locked]
    public int $appointmentId;

    public bool $askingCancel = false;

    public function mount(Appointment $appointment, string $token): void
    {
        abort_unless(hash_equals($appointment->respondToken(), $token), 404);
        $this->appointmentId = $appointment->id;
    }

    private function appointment(): Appointment
    {
        return Appointment::query()->with(['service', 'professional', 'customer'])->findOrFail($this->appointmentId);
    }

    public function confirm(): void
    {
        $a = $this->appointment();
        if ($a->status === 'confirmed' && $a->starts_at->isFuture()) {
            if (! $a->customer_confirmed_at) {
                $a->update(['customer_confirmed_at' => now()]);
                \App\Models\AdminNotification::notify('confirmed',
                    WhatsAppVoice::firstName((string) $a->customer?->name).' confirmou presença',
                    ($a->service?->name ?? 'Atendimento').', '.$a->starts_at->format('d/m \à\s H:i'),
                    route('admin.appointments.index', [], false));
            }
        }
    }

    public function cancelAndReschedule()
    {
        $a = $this->appointment();
        if ($a->status === 'confirmed' && $a->starts_at->isFuture()) {
            $a->update(['status' => 'cancelled']);
            \App\Models\AdminNotification::notify('cancelled',
                WhatsAppVoice::firstName((string) $a->customer?->name).' desmarcou o horário',
                ($a->service?->name ?? 'Atendimento').', '.$a->starts_at->format('d/m \à\s H:i').'. A vaga ficou livre.',
                route('admin.appointments.index', [], false));

            // Avisa o lojista (se ele cadastrou o WhatsApp do resumo do dia).
            $tenant = TenantContext::current();
            if ($tenant->daily_summary_phone) {
                SendWhatsAppMessage::dispatch($tenant, $tenant->daily_summary_phone,
                    'Aqui é o Léo: '.WhatsAppVoice::firstName((string) $a->customer?->name).' desmarcou o horário de '
                    .($a->service?->name ?? 'atendimento').' de '.$a->starts_at->format('d/m \à\s H:i').' pelo link do lembrete. A vaga já ficou livre na agenda.');
            }
        }

        return $this->redirect(route('portal.scheduling.index', array_filter(['service' => $a->service_id])));
    }

    public function render()
    {
        return view('livewire.portal.appointment-respond', [
            'appointment' => $this->appointment(),
            'theme' => HubTheme::current(),
            'tenant' => TenantContext::current(),
        ]);
    }
}
