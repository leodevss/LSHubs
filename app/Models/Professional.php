<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'photo_path', 'working_hours', 'active', 'position'])]
class Professional extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'working_hours' => 'array',
            'active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public static function defaultWorkingHours(): array
    {
        return [
            'mon' => ['08:00', '18:00'],
            'tue' => ['08:00', '18:00'],
            'wed' => ['08:00', '18:00'],
            'thu' => ['08:00', '18:00'],
            'fri' => ['08:00', '18:00'],
        ];
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
