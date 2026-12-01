<?php

namespace App\Livewire\Admin\WhatsAppSettings;

use App\Models\Tenant;
use App\Support\EvolutionApiClient;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Edit extends Component
{
    public ?string $state = null;

    public ?string $qrCode = null;

    public bool $hasScheduling = false;

    public bool $hasInvoicing = false;

    public string $appointmentConfirmationMessage = '';

    public string $appointmentRescheduleMessage = '';

    public string $invoiceReminderMessage = '';

    public string $invoiceGeneratedMessage = '';

    /** Resumo do dia (7h) no WhatsApp do dono + lembrete da véspera pro cliente. */
    public bool $dailySummaryEnabled = false;

    public string $dailySummaryPhone = '';

    public bool $appointmentRemindersEnabled = true;

    public bool $paymentReceiptEnabled = true;

    public string $paymentReceiptMessage = '';

    public function mount(EvolutionApiClient $client): void
    {
        $this->refreshStatus($client);

        $tenant = TenantContext::current();
        $this->hasScheduling = $tenant->hasModule('scheduling');
        $this->hasInvoicing = $tenant->hasModule('invoicing');
        $this->appointmentConfirmationMessage = $tenant->appointment_confirmation_message
            ?: Tenant::defaultAppointmentConfirmationMessage();
        $this->appointmentRescheduleMessage = $tenant->appointment_reschedule_message
            ?: Tenant::defaultAppointmentRescheduleMessage();
        $this->invoiceReminderMessage = $tenant->invoice_reminder_message
            ?: Tenant::defaultInvoiceReminderMessage();
        $this->invoiceGeneratedMessage = $tenant->invoice_generated_message
            ?: Tenant::defaultInvoiceGeneratedMessage();
        $this->dailySummaryEnabled = (bool) $tenant->daily_summary_enabled;
        $this->dailySummaryPhone = (string) $tenant->daily_summary_phone;
        $this->appointmentRemindersEnabled = (bool) $tenant->appointment_reminders_enabled;
        $this->paymentReceiptEnabled = (bool) $tenant->payment_receipt_enabled;
        $this->paymentReceiptMessage = $tenant->payment_receipt_message ?: Tenant::defaultPaymentReceiptMessage();
    }

    public function saveAutomations(): void
    {
        $this->resetErrorBag();
        $phone = preg_replace('/\D/', '', $this->dailySummaryPhone);
        if ($this->dailySummaryEnabled && (strlen($phone) < 10 || strlen($phone) > 13)) {
            $this->addError('dailySummaryPhone', 'Coloque o WhatsApp com DDD pra receber o resumo.');

            return;
        }

        TenantContext::current()->update([
            'daily_summary_enabled' => $this->dailySummaryEnabled,
            'daily_summary_phone' => $phone ?: null,
            'appointment_reminders_enabled' => $this->appointmentRemindersEnabled,
            'payment_receipt_enabled' => $this->paymentReceiptEnabled,
        ]);

        $this->dispatch('automations-saved');
    }

    /** Prévia do resumo de hoje, montada agora com os dados reais da loja. */
    public function summaryPreview(): string
    {
        return \App\Support\DailySummary::build(TenantContext::current());
    }

    /**
     * Renders whatever is currently typed in the textarea (not the saved
     * value) -- the whole point of the preview is to see the effect of an
     * edit before hitting save.
     */
    public function previewMessage(): string
    {
        return $this->withTemplate('appointment_confirmation_message', $this->appointmentConfirmationMessage)->renderAppointmentConfirmationMessage([
            'nome' => 'Maria Souza', 'servico' => 'Corte de cabelo', 'profissional' => 'Ana',
            'data' => now()->addDay()->format('d/m'), 'hora' => '14:30',
        ]);
    }

    public function saveAppointmentMessage(): void
    {
        $this->validate([
            'appointmentConfirmationMessage' => ['required', 'string', 'max:1000'],
        ]);

        TenantContext::current()->update([
            'appointment_confirmation_message' => $this->appointmentConfirmationMessage,
        ]);

        $this->dispatch('message-saved');
    }

    public function resetAppointmentMessage(): void
    {
        $this->appointmentConfirmationMessage = Tenant::defaultAppointmentConfirmationMessage();

        TenantContext::current()->update(['appointment_confirmation_message' => null]);

        $this->dispatch('message-saved');
    }

    public function previewRescheduleMessage(): string
    {
        return $this->withTemplate('appointment_reschedule_message', $this->appointmentRescheduleMessage)->renderAppointmentRescheduleMessage([
            'nome' => 'Maria Souza', 'servico' => 'Corte de cabelo',
            'data' => now()->addDay()->format('d/m'), 'hora' => '14:30',
            'link' => TenantContext::current()->publicUrl('portal.scheduling.index'),
        ]);
    }

    public function saveRescheduleMessage(): void
    {
        $this->validate([
            'appointmentRescheduleMessage' => ['required', 'string', 'max:1000'],
        ]);

        TenantContext::current()->update([
            'appointment_reschedule_message' => $this->appointmentRescheduleMessage,
        ]);

        $this->dispatch('message-saved');
    }

    public function resetRescheduleMessage(): void
    {
        $this->appointmentRescheduleMessage = Tenant::defaultAppointmentRescheduleMessage();

        TenantContext::current()->update(['appointment_reschedule_message' => null]);

        $this->dispatch('message-saved');
    }

    public function previewInvoiceReminderMessage(): string
    {
        return $this->withTemplate('invoice_reminder_message', $this->invoiceReminderMessage)->renderInvoiceReminderMessage([
            'nome' => 'Maria Souza', 'valor' => '150,00', 'quando' => 'vence em 5 dias, no dia '.now()->addDays(5)->format('d/m'),
            'vencimento' => now()->addDays(5)->format('d/m/Y'), 'descricao' => 'Mensalidade',
            'link' => TenantContext::current()->publicUrl('portal.invoices.index'),
        ]);
    }

    public function saveInvoiceReminderMessage(): void
    {
        $this->validate([
            'invoiceReminderMessage' => ['required', 'string', 'max:1000'],
        ]);

        TenantContext::current()->update([
            'invoice_reminder_message' => $this->invoiceReminderMessage,
        ]);

        $this->dispatch('message-saved');
    }

    public function resetInvoiceReminderMessage(): void
    {
        $this->invoiceReminderMessage = Tenant::defaultInvoiceReminderMessage();

        TenantContext::current()->update(['invoice_reminder_message' => null]);

        $this->dispatch('message-saved');
    }

    public function previewInvoiceGeneratedMessage(): string
    {
        return $this->withTemplate('invoice_generated_message', $this->invoiceGeneratedMessage)->renderInvoiceGeneratedMessage([
            'nome' => 'Maria Souza', 'quantidade' => 1, 'descricao' => 'Mensalidade',
            'valor' => '150,00', 'vencimento' => now()->addDays(10)->format('d/m/Y'),
            'link' => TenantContext::current()->publicUrl('portal.invoices.index'),
        ]);
    }

    public function previewPaymentReceiptMessage(): string
    {
        return $this->withTemplate('payment_receipt_message', $this->paymentReceiptMessage)->renderPaymentReceiptMessage([
            'nome' => 'Maria Souza', 'valor' => '150,00', 'data' => now()->format('d/m'),
            'descricao' => 'Mensalidade · Parcela 3/6', 'comprovante' => 'https://www.asaas.com/comprovantes/exemplo',
        ]);
    }

    public function savePaymentReceiptMessage(): void
    {
        $this->validate([
            'paymentReceiptMessage' => ['required', 'string', 'max:1000'],
        ]);

        TenantContext::current()->update([
            'payment_receipt_message' => $this->paymentReceiptMessage,
        ]);

        $this->dispatch('message-saved');
    }

    public function resetPaymentReceiptMessage(): void
    {
        $this->paymentReceiptMessage = Tenant::defaultPaymentReceiptMessage();

        TenantContext::current()->update(['payment_receipt_message' => null]);

        $this->dispatch('message-saved');
    }

    /** A loja com o texto que está sendo digitado (sem salvar) -- a prévia usa o mesmo caminho do envio real. */
    private function withTemplate(string $column, string $text): Tenant
    {
        $copy = clone TenantContext::current();
        $copy->{$column} = $text;

        return $copy;
    }

    public function saveInvoiceGeneratedMessage(): void
    {
        $this->validate([
            'invoiceGeneratedMessage' => ['required', 'string', 'max:1000'],
        ]);

        TenantContext::current()->update([
            'invoice_generated_message' => $this->invoiceGeneratedMessage,
        ]);

        $this->dispatch('message-saved');
    }

    public function resetInvoiceGeneratedMessage(): void
    {
        $this->invoiceGeneratedMessage = Tenant::defaultInvoiceGeneratedMessage();

        TenantContext::current()->update(['invoice_generated_message' => null]);

        $this->dispatch('message-saved');
    }

    /**
     * Polled from the view while a QR is on screen -- Baileys QR codes
     * expire in well under a minute, so this both detects a completed scan
     * and keeps handing out a fresh code until then.
     */
    public function refreshStatus(EvolutionApiClient $client): void
    {
        $tenant = TenantContext::current();
        $status = $client->status($tenant);

        $this->state = $status['state'] ?? null;

        if ($this->state === 'connecting') {
            $this->qrCode = $client->qrCode($tenant);
        } else {
            $this->qrCode = null;
        }
    }

    public function connect(EvolutionApiClient $client): void
    {
        $tenant = TenantContext::current();

        if ($this->state === null) {
            $client->createInstance($tenant);
        }

        $this->qrCode = $client->qrCode($tenant);
        $this->state = 'connecting';
    }

    public function disconnect(EvolutionApiClient $client): void
    {
        $client->disconnect(TenantContext::current());
        $this->refreshStatus($client);
    }

    public function render()
    {
        return view('livewire.admin.whats-app-settings.edit');
    }
}
