<?php

namespace App\Livewire\Admin\ServiceOrders;

use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Create extends Component
{
    use WithFileUploads;

    public ?int $customerId = null;

    public string $description = '';

    public string $value = '';

    public string $status = 'aberta';

    /** Pending upload, not yet saved. */
    public $attachment = null;

    public function mount(Request $request): void
    {
        abort_unless(TenantContext::current()->hasModule('service_orders'), 404);

        $this->customerId = $request->integer('customer') ?: null;
    }

    public function save()
    {
        $this->validate([
            // Rule::exists bypasses Eloquent's global scopes (raw query
            // builder), so the tenant_id constraint must be explicit here --
            // otherwise a tampered customerId from another tenant would pass.
            'customerId' => [
                'required',
                Rule::exists('customers', 'id')->where('tenant_id', TenantContext::current()->id),
            ],
            'description' => ['required', 'string', 'max:1000'],
            'value' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:aberta,em_andamento,concluida,cancelada'],
            'attachment' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $order = ServiceOrder::query()->create([
            'customer_id' => $this->customerId,
            'description' => $this->description,
            'value' => $this->value ?: null,
            'status' => $this->status,
            'attachment_path' => $this->attachment?->store('service-orders', 'public'),
        ]);

        return $this->redirectRoute('admin.service-orders.show', $order, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.service-orders.create', [
            'customers' => Customer::query()->orderBy('name')->get(),
        ]);
    }
}
