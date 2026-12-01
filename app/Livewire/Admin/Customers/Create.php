<?php

namespace App\Livewire\Admin\Customers;

use App\Models\Customer;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Create extends Component
{
    public string $name = '';

    public string $cpf = '';

    public string $email = '';

    public string $phone = '';

    public string $addressLine = '';

    public string $addressNumber = '';

    public string $complemento = '';

    public string $addressNeighborhood = '';

    public string $addressCity = '';

    public string $addressState = '';

    public string $addressZip = '';

    public function save()
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'cpf' => ['required', 'string'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'addressLine' => ['nullable', 'string', 'max:255'],
            'addressNumber' => ['nullable', 'string', 'max:20'],
            'complemento' => ['nullable', 'string', 'max:255'],
            'addressNeighborhood' => ['nullable', 'string', 'max:255'],
            'addressCity' => ['nullable', 'string', 'max:255'],
            'addressState' => ['nullable', 'string', 'max:2'],
            'addressZip' => ['nullable', 'string', 'max:20'],
        ]);

        $cpf = preg_replace('/\D/', '', $this->cpf);

        if (strlen($cpf) !== 11) {
            $this->addError('cpf', 'CPF deve ter 11 dígitos.');

            return;
        }

        $exists = Customer::query()->where('tenant_id', TenantContext::current()->id)
            ->where('cpf', $cpf)
            ->exists();

        if ($exists) {
            $this->addError('cpf', 'Já existe um cliente com esse CPF.');

            return;
        }

        $customer = Customer::query()->create([
            'name' => $this->name,
            'cpf' => $cpf,
            'email' => $this->email ?: null,
            'phone' => $this->phone ?: null,
            'address_line' => $this->addressLine ?: null,
            'address_number' => $this->addressNumber ?: null,
            'complemento' => $this->complemento ?: null,
            'address_neighborhood' => $this->addressNeighborhood ?: null,
            'address_city' => $this->addressCity ?: null,
            'address_state' => $this->addressState ?: null,
            'address_zip' => $this->addressZip ?: null,
        ]);

        return $this->redirectRoute('admin.customers.show', $customer, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.customers.create');
    }
}
