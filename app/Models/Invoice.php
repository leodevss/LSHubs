<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id', 'service_order_id', 'order_id', 'amount', 'description', 'due_date', 'status',
    'installment_group_id', 'installment_number', 'installment_total',
    'asaas_charge_id', 'asaas_pix_qrcode', 'asaas_boleto_url', 'asaas_payment_link', 'paid_at',
    'reminder_5d_sent_at', 'reminder_due_sent_at', 'reminder_overdue_sent_at', 'asaas_dunning_id', 'dunning_requested_at',
    'manual_reminder_sent_at', 'receipt_url', 'paid_via', 'receipt_sent_at',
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
            'reminder_overdue_sent_at' => 'datetime',
            'dunning_requested_at' => 'datetime',
            'manual_reminder_sent_at' => 'datetime',
            'receipt_sent_at' => 'datetime',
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
     * The link sent in payment reminders. Falls back to the client area
     * (not this invoice's own page) until a real Asaas charge (with its own
     * checkout link) exists -- lands the customer on their dashboard, which
     * already surfaces the nearest-due invoice front and center.
     */
    public function paymentLinkUrl(): string
    {
        return $this->asaas_payment_link ?: $this->tenant->publicUrl('portal.dashboard');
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

    public function isInstallmentPlan(): bool
    {
        return $this->installment_total !== null && $this->installment_total > 1;
    }

    /** "Parcela 2/6" -- null pra cobrança avulsa de parcela única (installment_total é 1 ou vazio). */
    public function installmentLabel(): ?string
    {
        return $this->isInstallmentPlan() ? "Parcela {$this->installment_number}/{$this->installment_total}" : null;
    }
}
