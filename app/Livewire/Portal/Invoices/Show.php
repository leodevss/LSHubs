<?php

namespace App\Livewire\Portal\Invoices;

use App\Models\Invoice;
use App\Support\AsaasClient;
use Illuminate\Support\Facades\Log;
use Throwable;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Show extends Component
{
    public Invoice $invoice;

    public function mount(Invoice $invoice): void
    {
        abort_unless(TenantContext::current()->hasModule('invoicing'), 404);

        // The TenantScope global scope already keeps this route-model-bound
        // lookup within the current tenant; this additionally confirms the
        // invoice belongs to the logged-in customer specifically, not just
        // to the tenant at large.
        abort_unless($invoice->customer_id === Auth::guard('portal')->id(), 404);

        $this->invoice = $invoice;
    }

    /** PIX (QR + copia e cola): null = ainda não buscou; [] = não tem PIX pra essa cobrança. */
    public ?array $pix = null;

    /**
     * Busca o PIX no Asaas depois que a tela abre (wire:init) e guarda na
     * própria cobrança -- a próxima visita não chama o Asaas de novo.
     */
    public function loadPix(): void
    {
        $invoice = $this->invoice;

        if ($invoice->status === 'pago' || ! $invoice->asaas_charge_id) {
            $this->pix = [];

            return;
        }

        $cached = $invoice->asaas_pix_qrcode ? json_decode($invoice->asaas_pix_qrcode, true) : null;
        if (is_array($cached) && ! empty($cached['payload'])) {
            $this->pix = ['payload' => $cached['payload'], 'image' => $cached['image'] ?? ''];

            return;
        }

        try {
            $tenant = TenantContext::current();
            $pix = $tenant->hasAsaasConfigured() ? AsaasClient::for($tenant)->pixQrCode($invoice->asaas_charge_id) : null;
        } catch (Throwable $e) {
            Log::warning('Portal PIX: '.$e->getMessage());
            $pix = null;
        }

        if ($pix) {
            $invoice->forceFill(['asaas_pix_qrcode' => json_encode($pix)])->save();
            $this->pix = ['payload' => $pix['payload'], 'image' => $pix['image']];
        } else {
            $this->pix = [];
        }
    }

    public function render()
    {
        // Outras parcelas da mesma venda/contrato -- dá contexto do plano
        // inteiro ("essa é a 2 de 6") em vez de mostrar cada cobrança como
        // se fosse isolada, o que confunde quem não lembra que parcelou.
        $planInvoices = $this->invoice->installment_group_id
            ? Invoice::query()
                ->where('installment_group_id', $this->invoice->installment_group_id)
                ->orderBy('installment_number')
                ->get()
            : collect();

        return view('livewire.portal.invoices.show', [
            'theme' => HubTheme::current(),
            'planInvoices' => $planInvoices,
        ]);
    }
}
