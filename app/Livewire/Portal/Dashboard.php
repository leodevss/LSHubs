<?php

namespace App\Livewire\Portal;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ServiceOrder;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Dashboard extends Component
{
    public function render()
    {
        $customer = Auth::guard('portal')->user();
        $tenant = TenantContext::current();

        $whatsappUrl = null;

        if (filled($tenant->whatsapp_sender_number)) {
            $number = preg_replace('/\D/', '', $tenant->whatsapp_sender_number);
            $text = "Olá! Sou o cliente {$customer->name} e preciso de ajuda.";
            $whatsappUrl = 'https://wa.me/'.$number.'?text='.urlencode($text);
        }

        $invoiceSummary = null;

        if ($tenant->hasModule('invoicing')) {
            $openInvoices = Invoice::query()
                ->where('customer_id', $customer->id)
                ->whereIn('status', ['pendente', 'atrasado'])
                ->orderBy('due_date')
                ->get();

            $invoiceSummary = [
                'count' => $openInvoices->count(),
                'total' => $openInvoices->sum('amount'),
                // Earliest due_date sorts overdue invoices first automatically
                // (their due dates already sit in the past), so this is
                // always the one the customer most urgently needs to see.
                'nearest' => $openInvoices->first(),
            ];
        }

        $orderSummary = null;

        if ($tenant->hasModule('catalog') && $tenant->catalog_show_prices) {
            $orderSummary = [
                'count' => Order::query()
                    ->where('customer_id', $customer->id)
                    ->where('status', '!=', 'entregue')
                    ->where('status', '!=', 'cancelado')
                    ->count(),
            ];
        }

        $serviceOrderSummary = null;

        if ($tenant->hasModule('service_orders')) {
            $openServiceOrders = ServiceOrder::query()
                ->where('customer_id', $customer->id)
                ->whereIn('status', ['aberta', 'em_andamento'])
                ->latest()
                ->get();

            // Only worth a card while something's actually in progress --
            // once everything's concluída/cancelada there's nothing timely
            // to surface here (the full history still lives under Conta).
            if ($openServiceOrders->isNotEmpty()) {
                $serviceOrderSummary = [
                    'count' => $openServiceOrders->count(),
                    'nearest' => $openServiceOrders->first(),
                ];
            }
        }

        return view('livewire.portal.dashboard', [
            'customer' => $customer,
            'theme' => HubTheme::current(),
            'whatsappUrl' => $whatsappUrl,
            'nextAppointment' => $tenant->hasModule('scheduling')
                ? Appointment::query()
                    ->with(['professional', 'service'])
                    ->where('customer_id', $customer->id)
                    ->where('status', 'confirmed')
                    ->where('starts_at', '>=', now())
                    ->orderBy('starts_at')
                    ->first()
                : null,
            'invoiceSummary' => $invoiceSummary,
            'orderSummary' => $orderSummary,
            'serviceOrderSummary' => $serviceOrderSummary,
            'contractSummary' => $tenant->hasModule('contract') && $customer->contract_ends_at ? [
                'days' => $customer->contractDaysRemaining(),
                'ends' => $customer->contract_ends_at,
                // Quanto do contrato já passou (0-100) -- a barrinha do cartão.
                'progress' => $customer->contract_started_at
                    ? (int) max(0, min(100, round(
                        $customer->contract_started_at->diffInDays(now()) / max(1, $customer->contract_started_at->diffInDays($customer->contract_ends_at)) * 100
                    )))
                    : null,
            ] : null,
            'tenant' => $tenant,
        ]);
    }
}
