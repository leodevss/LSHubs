<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id', 'service_order_id', 'order_id', 'amount', 'due_date', 'status',
    'asaas_charge_id', 'asaas_pix_qrcode', 'asaas_boleto_url', 'asaas_payment_link', 'paid_at',
    'reminder_5d_sent_at', 'reminder_due_sent_at', 'asaas_dunning_id', 'dunning_requested_at',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use BelongsToTenant, HasFactory;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'reminder_5d_sent_at' => 'datetime',
            'reminder_due_sent_at' => 'datetime',
            'dunning_requested_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The link sent in payment reminders. Falls back to the invoice's own
     * page in the client portal until a real Asaas charge (with its own
     * checkout link) exists for this invoice.
     */
    public function paymentLinkUrl(): string
    {
        return $this->asaas_payment_link ?: $this->tenant->publicUrl('portal.invoices.show', $this);
    }

    /**
     * Asaas technically allows a dunning request from 5 days overdue, but
     * common practice (and what this tenant chose) is to wait longer, giving
     * the customer real room to pay before this gets used.
     */
    public function isEligibleForDunning(int $minOverdueDays = 30): bool
    {
        return $this->status === 'atrasado'
            && $this->asaas_charge_id
            && ! $this->asaas_dunning_id
            && $this->due_date->diffInDays(now()) >= $minOverdueDays;
    }
}
