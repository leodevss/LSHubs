<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\ServiceOrder;
use App\Support\EvolutionApiClient;
use App\Support\SetupProgress;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function hideChecklist(): void
    {
        // Vale pra sempre (antes era só na sessão e voltava a cada login).
        TenantContext::current()->update(['onboarding_dismissed_at' => now()]);
    }

    private function checklist(EvolutionApiClient $whatsapp): array
    {
        return SetupProgress::steps(TenantContext::current(), $whatsapp);
    }

    public function render(EvolutionApiClient $whatsapp)
    {
        $tenant = TenantContext::current();
        $checklist = $this->checklist($whatsapp);
        $checklistDone = collect($checklist)->every(fn (array $step) => $step['done']);
        $hubUrl = $tenant->publicUrl('portal.hub');

        return view('livewire.admin.dashboard', [
            'hubUrl' => $hubUrl,
            // Third-party QR image service, embedded client-side only -- the
            // only data it sees is the hub URL, which is already meant to be
            // shared publicly. Avoids pulling in a QR-generation dependency
            // for what's a print-it-occasionally nicety.
            'hubQrCodeUrl' => 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=8&data='.urlencode($hubUrl),
            'hubVisitsCount' => $tenant->hub_visits_count,
            'hubDevices' => \App\Support\HubVisits::summary($tenant),
            'customersCount' => Customer::query()->count(),
            'openServiceOrders' => $tenant->hasModule('service_orders')
                ? ServiceOrder::query()->whereIn('status', ['aberta', 'em_andamento'])->count()
                : null,
            'overdueInvoices' => $tenant->hasModule('invoicing')
                ? Invoice::query()->where('status', 'atrasado')->count()
                : null,
            'appointmentsToday' => $tenant->hasModule('scheduling')
                ? Appointment::query()->where('status', 'confirmed')->whereDate('starts_at', today())->count()
                : null,
            'checklist' => $checklist,
            'showChecklist' => ! $checklistDone && ! $tenant->onboarding_dismissed_at,
            'adminFirstName' => (string) strtok(trim((string) auth('admin')->user()?->name), ' '),
            'greeting' => match (true) {
                now()->hour < 12 => 'Bom dia', now()->hour < 18 => 'Boa tarde', default => 'Boa noite'
            },
            'leoSuggestions' => array_values(array_filter([
                $tenant->hasModule('invoicing') ? 'Quem está devendo?' : null,
                $tenant->hasModule('invoicing') ? 'Como estão as finanças do mês?' : null,
                $tenant->hasModule('scheduling') ? 'Como está minha agenda hoje?' : null,
                $tenant->hasModule('catalog') ? 'Tem pedido pendente?' : null,
                'Me dá um resumo do negócio',
                'Cadastrar um cliente',
            ])),
            'receivedThisMonth' => $tenant->hasModule('invoicing')
                ? (float) Invoice::query()->where('status', 'pago')->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount')
                : null,
            'overdueAmount' => $tenant->hasModule('invoicing')
                ? (float) Invoice::query()->whereIn('status', ['pendente', 'atrasado'])->whereDate('due_date', '<', today())->sum('amount')
                : null,
        ]);
    }
}
