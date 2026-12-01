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

    /** hoje | amanha | semana | proximos | anteriores */
    #[Url(as: 'periodo')]
    public string $period = 'proximos';

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('scheduling'), 404);
    }

    public function cancel(int $id): void
    {
        Appointment::query()->where('id', $id)->update(['status' => 'cancelled']);
    }

    private function periodQuery($query, string $period)
    {
        $now = now();

        return match ($period) {
            'hoje' => $query->whereDate('starts_at', $now->toDateString()),
            'amanha' => $query->whereDate('starts_at', $now->copy()->addDay()->toDateString()),
            'semana' => $query->whereBetween('starts_at', [$now->copy()->startOfDay(), $now->copy()->endOfWeek()]),
            'anteriores' => $query->where('starts_at', '<', $now->copy()->startOfDay()),
            default => $query->where('starts_at', '>=', $now->copy()->startOfDay()),
        };
    }

    private function base()
    {
        return Appointment::query()
            ->where('status', 'confirmed')
            ->when($this->professionalId, fn ($query) => $query->where('professional_id', $this->professionalId));
    }

    /**
     * @return Collection<int, Collection<int, Appointment>>
     */
    private function groupedAppointments(): Collection
    {
        return $this->periodQuery($this->base()->with(['customer', 'professional', 'service']), $this->period)
            ->orderBy('starts_at', $this->period === 'anteriores' ? 'desc' : 'asc')
            ->limit(300)
            ->get()
            ->groupBy(fn (Appointment $appointment) => $appointment->starts_at->toDateString());
    }

    public function render()
    {
        return view('livewire.admin.appointments.index', [
            'professionals' => Professional::query()->orderBy('position')->orderBy('name')->get(),
            'groupedAppointments' => $this->groupedAppointments(),
            'counts' => collect(['hoje', 'amanha', 'semana', 'proximos', 'anteriores'])
                ->mapWithKeys(fn ($p) => [$p => $this->periodQuery($this->base(), $p)->count()])->all(),
        ]);
    }
}
