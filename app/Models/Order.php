<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'customer_id', 'invoice_id', 'status', 'total_amount', 'notes',
    'fulfillment_method',
    'delivery_address_line', 'delivery_address_number', 'delivery_complement', 'delivery_address_neighborhood',
    'delivery_address_city', 'delivery_address_state', 'delivery_address_zip',
    'delivery_latitude', 'delivery_longitude', 'delivery_fee', 'delivery_distance_km',
    'scheduled_slot_starts_at', 'scheduled_slot_ends_at',
])]
class Order extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'delivery_distance_km' => 'decimal:2',
            'delivery_latitude' => 'decimal:7',
            'delivery_longitude' => 'decimal:7',
            'scheduled_slot_starts_at' => 'datetime',
            'scheduled_slot_ends_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    public function isDelivery(): bool
    {
        return $this->fulfillment_method === 'entrega';
    }
}
