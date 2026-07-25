<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['customer_id', 'client_name', 'client_location', 'client_contact', 'notes'])]
class Quote extends Model
{
    use BelongsToTenant;

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('position');
    }

    public function total(): string
    {
        return number_format($this->items->sum(fn (QuoteItem $item) => $item->quantity * $item->unit_price), 2, ',', '.');
    }
}
