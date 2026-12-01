<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'photo_path', 'working_hours', 'available_from', 'available_until', 'active', 'position'])]
class Professional extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'working_hours' => 'array',
            'available_from' => 'date',
            'available_until' => 'date',
            'active' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * Whether the recurring weekly schedule should still apply on this
     * date -- both bounds are optional, so a professional with neither set
     * behaves exactly as before (recurs indefinitely).
     */
    public function isAvailableOn(Carbon $date): bool
    {
        if ($this->available_from && $date->lt($this->available_from)) {
            return false;
        }

        if ($this->available_until && $date->gt($this->available_until)) {
            return false;
        }

        return true;
    }

    public static function defaultWorkingHours(): array
    {
        $day = ['open' => '08:00', 'close' => '18:00', 'break_start' => null, 'break_end' => null];

        return [
            'mon' => $day,
            'tue' => $day,
            'wed' => $day,
            'thu' => $day,
            'fri' => $day,
        ];
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
