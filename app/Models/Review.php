<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Avaliação do Hub ("Avalie e ganhe") -- ver a migração. */
#[Fillable(['customer_id', 'name', 'phone', 'rating', 'comment', 'status', 'source', 'coupon_code', 'coupon_expires_at', 'coupon_used_at'])]
class Review extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'coupon_expires_at' => 'datetime',
            'coupon_used_at' => 'datetime',
        ];
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    /** Nome como aparece no Hub: "Ana S." (nunca o nome completo nem o telefone). */
    public function publicName(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [''];
        $first = Str::ucfirst(mb_strtolower($parts[0]));
        $last = count($parts) > 1 ? mb_strtoupper(mb_substr(end($parts), 0, 1)).'.' : '';

        return trim($first.' '.$last);
    }

    public function couponStatus(): ?string
    {
        if (! $this->coupon_code) {
            return null;
        }
        if ($this->coupon_used_at) {
            return 'usado';
        }

        return $this->coupon_expires_at && $this->coupon_expires_at->isPast() ? 'vencido' : 'valido';
    }

    /** Código curto, fácil de ditar no WhatsApp: "VALEU-7K2F" (sem 0/O/1/I). */
    public static function newCouponCode(): string
    {
        do {
            $code = 'VALEU-'.collect(range(1, 4))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (static::query()->where('coupon_code', $code)->exists());

        return $code;
    }
}
