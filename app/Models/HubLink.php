<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'label', 'url', 'description', 'icon', 'enabled', 'position'])]
class HubLink extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function isBuiltIn(): bool
    {
        return $this->type !== 'custom';
    }
}
