<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Store-wide delivery window configuration for the Catálogo module -- one
 * row per tenant, analogous to HubModuleSetting. Unlike Professional's
 * working_hours (a person's own calendar), this is capacity for the whole
 * store, checked against by DeliverySlotFinder.
 */
#[Fillable(['working_hours', 'slot_duration_minutes', 'capacity_per_slot', 'delivery_fee_tiers'])]
class DeliverySetting extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'working_hours' => 'array',
            'slot_duration_minutes' => 'integer',
            'capacity_per_slot' => 'integer',
            'delivery_fee_tiers' => 'array',
        ];
    }

    public function hasConfiguredWindows(): bool
    {
        return filled($this->working_hours);
    }

    public function hasFeeTiers(): bool
    {
        return filled($this->delivery_fee_tiers);
    }

    /**
     * First tier whose up_to_km covers the given distance (tiers are stored
     * ascending), or null if the distance is beyond the last -- meaning
     * outside the store's delivery radius.
     *
     * @return array{up_to_km: float, fee: float}|null
     */
    public function feeForDistance(float $km): ?array
    {
        foreach ($this->delivery_fee_tiers ?? [] as $tier) {
            if ($km <= (float) $tier['up_to_km']) {
                return ['up_to_km' => (float) $tier['up_to_km'], 'fee' => (float) $tier['fee']];
            }
        }

        return null;
    }
}
