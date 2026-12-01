<?php

namespace App\Livewire\Professional\Schedule;

use App\Models\Appointment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The whole point of the Nivel 2.5 "professional" guard: a read-only view
 * of just the logged-in professional's own day, no client contact info, no
 * cancel/reschedule -- those stay the lojista's job on the Admin panel.
 */
#[Layout('layouts.professional')]
class Index extends Component
{
    #[Url]
    public string $date = '';

    public function mount(): void
    {
        if ($this->date === '') {
            $this->date = now()->toDateString();
        }
    }

    public function previousDay(): void
    {
        $this->date = Carbon::parse($this->date)->subDay()->toDateString();
    }

    public function nextDay(): void
    {
        $this->date = Carbon::parse($this->date)->addDay()->toDateString();
    }

    public function goToToday(): void
    {
        $this->date = now()->toDateString();
    }

    /**
     * @return Collection<int, Appointment>
     */
    private function appointments(): Collection
    {
        $professionalId = Auth::guard('professional')->user()->professional_id;

        return Appointment::query()
            ->with(['customer', 'service'])
            ->where('professional_id', $professionalId)
            ->where('status', 'confirmed')
            ->whereDate('starts_at', $this->date)
            ->orderBy('starts_at')
            ->get();
    }

    public function render()
    {
        return view('livewire.professional.schedule.index', [
            'appointments' => $this->appointments(),
            'carbonDate' => Carbon::parse($this->date),
        ]);
    }
}
