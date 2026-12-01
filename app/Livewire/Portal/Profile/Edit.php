<?php

namespace App\Livewire\Portal\Profile;

use App\Models\ServiceOrder;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Edit extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $addressLine = '';

    public string $complemento = '';

    public string $addressCity = '';

    public string $addressState = '';

    public string $addressZip = '';

    public function mount(): void
    {
        $this->fillFromCustomer();
    }

    /**
     * Also used to discard unsaved edits when the user cancels out of edit
     * mode without saving -- re-reads from the DB rather than trusting
     * whatever is currently sitting in the form fields.
     */
    public function cancel(): void
    {
        $this->resetValidation();
        $this->fillFromCustomer();
    }

    private function fillFromCustomer(): void
    {
        $customer = Auth::guard('portal')->user();

        $this->name = $customer->name;
        $this->email = (string) $customer->email;
        $this->phone = (string) $customer->phone;
        $this->addressLine = (string) $customer->address_line;
        $this->complemento = (string) $customer->complemento;
        $this->addressCity = (string) $customer->address_city;
        $this->addressState = (string) $customer->address_state;
        $this->addressZip = (string) $customer->address_zip;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'addressLine' => ['nullable', 'string', 'max:255'],
            'complemento' => ['nullable', 'string', 'max:255'],
            'addressCity' => ['nullable', 'string', 'max:255'],
            'addressState' => ['nullable', 'string', 'max:2'],
            'addressZip' => ['nullable', 'string', 'max:20'],
        ]);

        Auth::guard('portal')->user()->update([
            'name' => $this->name,
            'email' => $this->email ?: null,
            'phone' => $this->phone ?: null,
            'address_line' => $this->addressLine ?: null,
            'complemento' => $this->complemento ?: null,
            'address_city' => $this->addressCity ?: null,
            'address_state' => $this->addressState ?: null,
            'address_zip' => $this->addressZip ?: null,
        ]);

        $this->dispatch('profile-saved');
    }

    public function render()
    {
        $tenant = TenantContext::current();

        return view('livewire.portal.profile.edit', [
            'customer' => Auth::guard('portal')->user(),
            'theme' => HubTheme::current(),
            'hasServiceOrders' => $tenant->hasModule('service_orders'),
            'openServiceOrderCount' => $tenant->hasModule('service_orders')
                ? ServiceOrder::query()
                    ->where('customer_id', Auth::guard('portal')->id())
                    ->whereIn('status', ['aberta', 'em_andamento'])
                    ->count()
                : 0,
            'hasContract' => $tenant->hasModule('contract'),
        ]);
    }
}
