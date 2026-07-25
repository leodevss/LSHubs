<?php

namespace App\Livewire\Portal;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Service;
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

        return view('livewire.portal.dashboard', [
            'customer' => $customer,
            'theme' => HubTheme::current(),
            'whatsappUrl' => $whatsappUrl,
            'services' => $tenant->hasModule('scheduling')
                ? Service::query()->where('active', true)->orderBy('position')->get()
                : null,
            'nextAppointment' => $tenant->hasModule('scheduling')
                ? Appointment::query()
                    ->with(['professional', 'service'])
                    ->where('customer_id', $customer->id)
                    ->where('status', 'confirmed')
                    ->where('starts_at', '>=', now())
                    ->orderBy('starts_at')
                    ->first()
                : null,
            'openInvoices' => $tenant->hasModule('invoicing')
                ? Invoice::query()
                    ->where('customer_id', $customer->id)
                    ->whereIn('status', ['pendente', 'atrasado'])
                    ->orderBy('due_date')
                    ->get()
                : null,
            'openOrders' => $tenant->hasModule('catalog')
                ? Order::query()
                    ->with('invoice')
                    ->where('customer_id', $customer->id)
                    ->where('status', '!=', 'entregue')
                    ->where('status', '!=', 'cancelado')
                    ->latest()
                    ->get()
                : null,
        ]);
    }
}
