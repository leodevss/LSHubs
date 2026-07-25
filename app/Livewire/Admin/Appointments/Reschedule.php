<?php

namespace App\Livewire\Admin\Appointments;

use App\Models\Appointment;
use App\Support\AppointmentSlotFinder;
use App\Support\TenantContext;
use App\Support\WhatsAppNotifier;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Reschedule extends Component
{
    public Appointment $appointment;

    public ?string $selectedDate = null;

    public ?string $rescheduledLabel = null;

    public function mount(Appointment $appointment): void
    {
        abort_unless(TenantContext::current()->hasModule('scheduling'), 404);
        abort_unless($appointment->status === 'confirmed', 404);

        $this->appointment = $appointment->load(['customer', 'service', 'professional']);
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
    }

    public function confirmReschedule(string $newStartsAt, WhatsAppNotifier $notifier): void
    {
        $service = $this->appointment->service;
        $professional = $this->appointment->professional;

        $start = Carbon::parse($newStartsAt);
        $end = $start->copy()->addMinutes($service?->duration_minutes ?? 60);

        $taken = Appointment::query()
            ->where('professional_id', $professional->id)
            ->where('status', 'confirmed')
            ->where('id', '!=', $this->appointment->id)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();

        if ($taken || $start->lt(now())) {
            $this->addError('slot', 'Esse horário já ficou ocupado. Escolha outro.');

            return;
        }

        $this->appointment->update(['starts_at' => $start, 'ends_at' => $end]);

        $customer = $this->appointment->customer;

        if ($customer?->phone) {
            $tenant = TenantContext::current();
            $link = $tenant->publicUrl('portal.scheduling.index');

            $message = sprintf(
                "Olá, %s! Desculpa, tivemos um imprevisto e precisamos remarcar seu horário%s. Ficou pro dia %s às %s, pode ser? Confirma esse dia e horário pra gente? Se esse horário não for bom pra você, é só acessar %s e escolher outro que funcione melhor. Desculpa o transtorno, e obrigado por ser nosso cliente!",
                explode(' ', $customer->name)[0],
                $service ? " de {$service->name}" : '',
                $start->format('d/m'),
                $start->format('H:i'),
                $link,
            );

            $notifier->send($tenant, $customer->phone, $message);
        }

        $this->rescheduledLabel = $start->translatedFormat('d/m').' às '.$start->format('H:i');
    }

    public function render(AppointmentSlotFinder $slotFinder)
    {
        $slotsByDate = [];
        $periodsForSelectedDate = [];

        if (! $this->rescheduledLabel && $this->appointment->service && $this->appointment->professional) {
            $slotsByDate = $slotFinder->availableSlots(
                $this->appointment->professional,
                $this->appointment->service,
                excludeAppointmentId: $this->appointment->id,
            );

            if ($this->selectedDate === null || ! isset($slotsByDate[$this->selectedDate])) {
                $this->selectedDate = array_key_first($slotsByDate);
            }

            if ($this->selectedDate) {
                $periodsForSelectedDate = $slotFinder->groupByPeriod($slotsByDate[$this->selectedDate]);
            }
        }

        return view('livewire.admin.appointments.reschedule', [
            'slotsByDate' => $slotsByDate,
            'periodsForSelectedDate' => $periodsForSelectedDate,
        ]);
    }
}
