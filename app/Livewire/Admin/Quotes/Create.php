<?php

namespace App\Livewire\Admin\Quotes;

use App\Models\Customer;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Create extends Component
{
    public ?int $customerId = null;

    public string $clientName = '';

    public string $clientLocation = '';

    public string $clientContact = '';

    public string $notes = '';

    /** @var array<int, array{description:string, quantity:string, unitPrice:string}> */
    public array $items = [
        ['description' => '', 'quantity' => '1', 'unitPrice' => ''],
    ];

    public string $documentNumber = '';

    public string $stateRegistration = '';

    public string $letterheadAddress = '';

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('service_orders'), 404);

        $tenant = TenantContext::current();
        $this->documentNumber = (string) $tenant->document_number;
        $this->stateRegistration = (string) $tenant->state_registration;
        $this->letterheadAddress = (string) $tenant->letterhead_address;
    }

    public function selectCustomer(): void
    {
        if (! $this->customerId) {
            return;
        }

        $customer = Customer::find($this->customerId);

        if ($customer) {
            $this->clientName = $customer->name;
            $this->clientContact = $customer->phone ?? '';
            $this->clientLocation = trim("{$customer->address_line}, {$customer->address_city}", ', ');
        }
    }

    public function addItem(): void
    {
        $this->items[] = ['description' => '', 'quantity' => '1', 'unitPrice' => ''];
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function saveCompanyInfo(): void
    {
        $this->validate([
            'documentNumber' => ['nullable', 'string', 'max:32'],
            'stateRegistration' => ['nullable', 'string', 'max:32'],
            'letterheadAddress' => ['nullable', 'string', 'max:255'],
        ]);

        TenantContext::current()->update([
            'document_number' => $this->documentNumber ?: null,
            'state_registration' => $this->stateRegistration ?: null,
            'letterhead_address' => $this->letterheadAddress ?: null,
        ]);

        $this->dispatch('company-info-saved');
    }

    public function save()
    {
        $this->validate([
            'clientName' => ['required', 'string', 'max:255'],
            'clientLocation' => ['nullable', 'string', 'max:255'],
            'clientContact' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unitPrice' => ['required', 'numeric', 'min:0'],
        ]);

        $quote = Quote::query()->create([
            'customer_id' => $this->customerId,
            'client_name' => $this->clientName,
            'client_location' => $this->clientLocation ?: null,
            'client_contact' => $this->clientContact ?: null,
            'notes' => $this->notes ?: null,
        ]);

        foreach ($this->items as $position => $item) {
            QuoteItem::query()->create([
                'quote_id' => $quote->id,
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unitPrice'],
                'position' => $position,
            ]);
        }

        return $this->redirectRoute('admin.quotes.show', $quote, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.quotes.create', [
            'customers' => Customer::query()->orderBy('name')->get(),
        ]);
    }
}
