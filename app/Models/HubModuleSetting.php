<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Holds the Hub Digital visual theme (background/button color) for the
 * tenant. The buttons themselves live in HubLink -- see that model.
 */
#[Fillable(['background_color', 'button_color'])]
class HubModuleSetting extends Model
{
    use BelongsToTenant;
}
