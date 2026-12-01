<?php

namespace App\Livewire\Admin\Professionals;

use App\Models\Professional;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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

    /** @var array<string, array{enabled: bool, open: string, close: string, hasBreak: bool, breakStart: string, breakEnd: string}> */
    public array $schedule = [];

    /** Optional -- blank means the weekly schedule above recurs indefinitely, same as before. */
    public string $availableFrom = '';

    public string $availableUntil = '';

    public ?User $accessUser = null;

    public string $accessEmail = '';

    public string $accessPassword = '';

    public function mount(Professional $professional): void
    {
        abort_unless(TenantContext::current()->hasModule('scheduling'), 404);

        $this->professional = $professional;
        $this->name = $professional->name;
        $this->currentPhotoUrl = $professional->photoUrl();
        $this->availableFrom = $professional->available_from?->toDateString() ?? '';
        $this->availableUntil = $professional->available_until?->toDateString() ?? '';

        $workingHours = $professional->working_hours ?: Professional::defaultWorkingHours();

        foreach (array_keys($this->dayLabels) as $day) {
            $dayHours = $workingHours[$day] ?? null;

            // Backward-compatible with the old [open, close] indexed shape,
            // in case a row hasn't gone through the break-time backfill yet.
            if (is_array($dayHours) && array_is_list($dayHours)) {
                $dayHours = ['open' => $dayHours[0] ?? '08:00', 'close' => $dayHours[1] ?? '18:00', 'break_start' => null, 'break_end' => null];
            }

            $this->schedule[$day] = [
                'enabled' => (bool) $dayHours,
                'open' => $dayHours['open'] ?? '08:00',
                'close' => $dayHours['close'] ?? '18:00',
                'hasBreak' => ! empty($dayHours['break_start']) && ! empty($dayHours['break_end']),
                'breakStart' => $dayHours['break_start'] ?? '12:00',
                'breakEnd' => $dayHours['break_end'] ?? '13:00',
            ];
        }

        $this->loadAccess();
    }

    protected function loadAccess(): void
    {
        $this->accessUser = User::query()
            ->where('type', 'professional')
            ->where('professional_id', $this->professional->id)
            ->first();

        $this->accessEmail = $this->accessUser?->email ?? '';
    }

    public function createAccess(): void
    {
        $this->validate([
            'accessEmail' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'accessPassword' => ['required', 'string', 'min:8'],
        ]);

        User::query()->create([
            'name' => $this->professional->name,
            'email' => $this->accessEmail,
            'password' => $this->accessPassword,
            'type' => 'professional',
            'tenant_id' => TenantContext::current()->id,
            'professional_id' => $this->professional->id,
        ]);

        $this->accessPassword = '';
        $this->loadAccess();
        $this->dispatch('access-saved');
    }

    public function resetAccessPassword(): void
    {
        $this->validate([
            'accessPassword' => ['required', 'string', 'min:8'],
        ]);

        $this->accessUser->update(['password' => $this->accessPassword]);

        $this->accessPassword = '';
        $this->dispatch('access-saved');
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
            'availableFrom' => ['nullable', 'date'],
            'availableUntil' => ['nullable', 'date', 'after_or_equal:availableFrom'],
        ]);

        $workingHours = [];

        foreach (array_keys($this->dayLabels) as $day) {
            $day_ = $this->schedule[$day];

            if (! $day_['enabled']) {
                continue;
            }

            if ($day_['open'] >= $day_['close']) {
                $this->addError("schedule.{$day}.close", 'O horário de fechamento precisa ser depois do de abertura.');

                return;
            }

            $breakStart = null;
            $breakEnd = null;

            if ($day_['hasBreak']) {
                if ($day_['breakStart'] >= $day_['breakEnd']) {
                    $this->addError("schedule.{$day}.breakEnd", 'O fim do intervalo precisa ser depois do início.');

                    return;
                }

                if ($day_['breakStart'] < $day_['open'] || $day_['breakEnd'] > $day_['close']) {
                    $this->addError("schedule.{$day}.breakEnd", 'O intervalo precisa estar dentro do horário de atendimento.');

                    return;
                }

                $breakStart = $day_['breakStart'];
                $breakEnd = $day_['breakEnd'];
            }

            $workingHours[$day] = [
                'open' => $day_['open'],
                'close' => $day_['close'],
                'break_start' => $breakStart,
                'break_end' => $breakEnd,
            ];
        }

        $update = [
            'name' => $this->name,
            'working_hours' => $workingHours,
            'available_from' => $this->availableFrom ?: null,
            'available_until' => $this->availableUntil ?: null,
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
