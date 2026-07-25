<?php

namespace App\Livewire\Portal;

use App\Models\HubLink;
use App\Models\Tenant;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Hub extends Component
{
    public bool $showQuoteForm = false;

    public string $quoteName = '';

    public string $quotePhone = '';

    public string $quoteMessage = '';

    public function toggleQuoteForm(): void
    {
        $this->showQuoteForm = ! $this->showQuoteForm;
    }

    public function sendQuote()
    {
        $this->validate([
            'quoteName' => ['required', 'string', 'max:255'],
            'quotePhone' => ['required', 'string', 'max:30'],
            'quoteMessage' => ['required', 'string', 'max:1000'],
        ]);

        $tenant = TenantContext::current();
        $number = preg_replace('/\D/', '', (string) $tenant->whatsapp_sender_number);

        $text = "Olá! Meu nome é {$this->quoteName} ({$this->quotePhone}).\n\n"
            ."Gostaria de um orçamento:\n{$this->quoteMessage}";

        return redirect()->away('https://wa.me/'.$number.'?text='.urlencode($text));
    }

    public function render()
    {
        $tenant = TenantContext::current();

        $links = HubLink::query()->where('enabled', true)->orderBy('position')->get()
            ->filter(function (HubLink $link) use ($tenant) {
                return match ($link->type) {
                    'address' => $tenant->hasCoordinates(),
                    'quick_quote' => filled($tenant->whatsapp_sender_number),
                    'scheduling' => $tenant->hasModule('scheduling'),
                    'catalog' => $tenant->hasModule('catalog'),
                    default => true,
                };
            });

        return view('livewire.portal.hub', [
            'tenant' => $tenant,
            'links' => $links,
            'theme' => HubTheme::current(),
            'clientAreaUrl' => Auth::guard('portal')->check() ? route('portal.dashboard') : route('portal.login'),
            'clientAreaDescription' => $this->clientAreaDescription($tenant),
            // Scheduling is public -- a visitor browses services/professionals/
            // times freely and is only asked to identify at the moment they
            // confirm a slot, so this never needs to detour through the CPF
            // login wall first.
            'schedulingUrl' => route('portal.scheduling.index'),
            'catalogUrl' => route('portal.catalog.index'),
        ]);
    }

    /**
     * The "Área do Cliente" Hub button always exists, but what it's FOR
     * varies a lot by business: a salão with only Agendamento active has
     * nothing to do with cobranças, so the copy shouldn't imply billing is
     * what's waiting behind it.
     */
    private function clientAreaDescription(Tenant $tenant): string
    {
        $hasInvoicing = $tenant->hasModule('invoicing');
        $hasScheduling = $tenant->hasModule('scheduling');

        return match (true) {
            $hasInvoicing && $hasScheduling => 'Cobranças, agendamento e muito mais',
            $hasInvoicing => 'Veja suas cobranças e pagamentos',
            $hasScheduling => 'Veja seus agendamentos e seu histórico',
            default => 'Sua área exclusiva',
        };
    }
}
