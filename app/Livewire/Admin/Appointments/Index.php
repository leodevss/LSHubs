<?php

namespace App\Livewire\Admin\Appointments;

use App\Models\Appointment;
use App\Models\Professional;
use App\Support\TenantContext;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    #[Url]
    public ?int $professionalId = null;

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('scheduling'), 404);
    }

    public function cancel(int $id): void
    {
        Appointment::query()->where('id', $id)->update(['status' => 'cancelled']);
    }

    /**
     * @return Collection<int, Collection<int, Appointment>>
     */
    private function groupedAppointments(): Collection
    {
        return Appointment::query()
            ->with(['customer', 'professional', 'service'])
            ->where('status', 'confirmed')
            ->when($this->professionalId, fn ($query) => $query->where('professional_id', $this->professionalId))
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (Appointment $appointment) => $appointment->starts_at->toDateString());
    }

    public function render()
    {
        return view('livewire.admin.appointments.index', [
            'professionals' => Professional::query()->orderBy('position')->orderBy('name')->get(),
            'groupedAppointments' => $this->groupedAppointments(),
        ]);
    }
}
