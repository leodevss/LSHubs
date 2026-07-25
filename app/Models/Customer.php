<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\CustomerFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * The Nivel 3 (Cliente Final) identity. Deliberately separate from `users`:
 * authentication is CPF-only (frictionless), with no password, so it has
 * different auth semantics than the Dev/Admin `users` table.
 */
#[Fillable([
    'cpf', 'asaas_customer_id', 'name', 'email', 'phone', 'active',
    'address_line', 'address_number', 'address_neighborhood', 'address_city', 'address_state', 'address_zip',
    'latitude', 'longitude', 'contract_path', 'contract_started_at', 'contract_ends_at',
    'contract_monthly_value',
])]
class Customer extends Model implements AuthenticatableContract
{
    /** @use HasFactory<CustomerFactory> */
    use Authenticatable, BelongsToTenant, HasFactory;

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'contract_started_at' => 'date',
            'contract_ends_at' => 'date',
            'contract_monthly_value' => 'decimal:2',
        ];
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Asaas's negativacao (Serasa) endpoint requires a fully structured
     * address -- this is the gate before even attempting that API call.
     */
    public function hasCompleteAddressForDunning(): bool
    {
        return filled($this->phone)
            && filled($this->address_line)
            && filled($this->address_number)
            && filled($this->address_neighborhood)
            && filled($this->address_zip);
    }

    public function formattedCpf(): string
    {
        return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $this->cpf);
    }

    public function contractUrl(): ?string
    {
        return $this->contract_path ? Storage::disk('public')->url($this->contract_path) : null;
    }

    /**
     * Positive = days remaining until contract_ends_at; negative = days
     * since it expired; null if no end date is set.
     */
    public function contractDaysRemaining(): ?int
    {
        if (! $this->contract_ends_at) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->contract_ends_at->copy()->startOfDay(), false);
    }
}
