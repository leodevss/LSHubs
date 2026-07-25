<?php

namespace App\Livewire\Admin\Professionals;

use App\Models\Professional;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Edit extends Component
{
    use WithFileUploads;

    public Professional $professional;

    public string $name = '';

    /** Pending upload, not yet saved. */
    public $photo = null;

    public ?string $currentPhotoUrl = null;

    public array $dayLabels = [
        'mon' => 'Segunda',
        'tue' => 'Terça',
        'wed' => 'Quarta',
        'thu' => 'Quinta',
        'fri' => 'Sexta',
        'sat' => 'Sábado',
        'sun' => 'Domingo',
    ];

    /** @var array<string, array{enabled: bool, open: string, close: string}> */
    public array $schedule = [];

    public function mount(Professional $professional): void
    {
        abort_unless(TenantContext::current()->hasModule('scheduling'), 404);

        $this->professional = $professional;
        $this->name = $professional->name;
        $this->currentPhotoUrl = $professional->photoUrl();

        $workingHours = $professional->working_hours ?: Professional::defaultWorkingHours();

        foreach (array_keys($this->dayLabels) as $day) {
            $this->schedule[$day] = [
                'enabled' => isset($workingHours[$day]),
                'open' => $workingHours[$day][0] ?? '08:00',
                'close' => $workingHours[$day][1] ?? '18:00',
            ];
        }
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
        ]);

        $workingHours = [];

        foreach (array_keys($this->dayLabels) as $day) {
            if (! $this->schedule[$day]['enabled']) {
                continue;
            }

            if ($this->schedule[$day]['open'] >= $this->schedule[$day]['close']) {
                $this->addError("schedule.{$day}.close", 'O horário de fechamento precisa ser depois do de abertura.');

                return;
            }

            $workingHours[$day] = [$this->schedule[$day]['open'], $this->schedule[$day]['close']];
        }

        $update = [
            'name' => $this->name,
            'working_hours' => $workingHours,
        ];

        if ($this->photo) {
            if ($this->professional->photo_path) {
                Storage::disk('public')->delete($this->professional->photo_path);
            }

            $update['photo_path'] = $this->photo->store('professionals', 'public');
            $this->photo = null;
        }

        $this->professional->update($update);
        $this->currentPhotoUrl = $this->professional->photoUrl();

        $this->dispatch('saved');
    }

    public function render()
    {
        return view('livewire.admin.professionals.edit');
    }
}
