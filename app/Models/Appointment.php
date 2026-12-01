<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['customer_id', 'professional_id', 'service_id', 'starts_at', 'ends_at', 'status', 'notes', 'reminder_sent_at', 'customer_confirmed_at'])]
class Appointment extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'customer_confirmed_at' => 'datetime',
        ];
    }

    /** Assinatura do link do lembrete: só quem recebeu a mensagem consegue confirmar/remarcar. */
    public function respondToken(): string
    {
        return substr(hash_hmac('sha256', "appointment|{$this->id}|{$this->customer_id}", (string) config('app.key')), 0, 32);
    }

    public function respondUrl(Tenant $tenant): string
    {
        return $tenant->publicUrl('portal.appointment.respond', ['appointment' => $this->id, 'token' => $this->respondToken()]);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
