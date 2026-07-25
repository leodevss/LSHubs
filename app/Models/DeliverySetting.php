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
#[Fillable(['working_hours', 'slot_duration_minutes', 'capacity_per_slot'])]
class DeliverySetting extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'working_hours' => 'array',
            'slot_duration_minutes' => 'integer',
            'capacity_per_slot' => 'integer',
        ];
    }

    public function hasConfiguredWindows(): bool
    {
        return filled($this->working_hours);
    }
}
