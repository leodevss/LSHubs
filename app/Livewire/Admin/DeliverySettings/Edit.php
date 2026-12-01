<?php

namespace App\Livewire\Admin\DeliverySettings;

use App\Models\DeliverySetting;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Edit extends Component
{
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

    public string $slotDurationMinutes = '120';

    public string $capacityPerSlot = '1';

    /** @var array<int, array{upToKm: string, fee: string}> */
    public array $feeTiers = [];

    public function mount(): void
    {
        $tenant = TenantContext::current();

        abort_unless($tenant->hasModule('catalog') && $tenant->catalog_show_prices, 404);

        $settings = $this->settings();
        $workingHours = $settings->working_hours ?: [];

        foreach (array_keys($this->dayLabels) as $day) {
            $this->schedule[$day] = [
                'enabled' => isset($workingHours[$day]),
                'open' => $workingHours[$day][0] ?? '09:00',
                'close' => $workingHours[$day][1] ?? '18:00',
            ];
        }

        $this->slotDurationMinutes = (string) $settings->slot_duration_minutes;
        $this->capacityPerSlot = (string) $settings->capacity_per_slot;

        $this->feeTiers = collect($settings->delivery_fee_tiers ?: [])
            ->map(fn ($tier) => ['upToKm' => (string) $tier['up_to_km'], 'fee' => (string) $tier['fee']])
            ->all();
    }

    public function addTier(): void
    {
        $this->feeTiers[] = ['upToKm' => '', 'fee' => ''];
    }

    public function removeTier(int $index): void
    {
        unset($this->feeTiers[$index]);
        $this->feeTiers = array_values($this->feeTiers);
    }

    public function save(): void
    {
        $this->validate([
            'slotDurationMinutes' => ['required', 'integer', 'min:15', 'max:480'],
            'capacityPerSlot' => ['required', 'integer', 'min:1', 'max:100'],
            'feeTiers' => ['array'],
            'feeTiers.*.upToKm' => ['required', 'numeric', 'min:0.1'],
            'feeTiers.*.fee' => ['required', 'numeric', 'min:0'],
        ], [], [
            'slotDurationMinutes' => 'duração do horário',
            'capacityPerSlot' => 'capacidade por horário',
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

        // Ascending order is what DeliverySetting::feeForDistance() relies
        // on to find the first tier that covers a given distance.
        $sortedTiers = collect($this->feeTiers)
            ->map(fn ($tier) => ['up_to_km' => (float) $tier['upToKm'], 'fee' => (float) $tier['fee']])
            ->sortBy('up_to_km')
            ->values()
            ->all();

        $this->settings()->update([
            'working_hours' => $workingHours,
            'slot_duration_minutes' => (int) $this->slotDurationMinutes,
            'capacity_per_slot' => (int) $this->capacityPerSlot,
            'delivery_fee_tiers' => $sortedTiers ?: null,
        ]);

        $this->dispatch('saved');
    }

    protected function settings(): DeliverySetting
    {
        return DeliverySetting::query()->firstOrCreate([
            'tenant_id' => TenantContext::current()->id,
        ], [
            'working_hours' => null,
            'slot_duration_minutes' => 120,
            'capacity_per_slot' => 1,
        ]);
    }

    public function render()
    {
        return view('livewire.admin.delivery-settings.edit');
    }
}
