<?php

namespace App\Livewire\Admin\ServiceOrders;

use App\Models\ServiceOrder;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Show extends Component
{
    use WithFileUploads;

    public ServiceOrder $order;

    public string $description = '';

    public string $value = '';

    public string $status = 'aberta';

    /** Pending replacement upload, not yet saved. */
    public $attachment = null;

    public function mount(ServiceOrder $order): void
    {
        abort_unless(TenantContext::current()->hasModule('service_orders'), 404);

        $this->order = $order;
        $this->description = $order->description;
        $this->value = (string) ($order->value ?? '');
        $this->status = $order->status;
    }

    public function save(): void
    {
        $this->validate([
            'description' => ['required', 'string', 'max:1000'],
            'value' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:aberta,em_andamento,concluida,cancelada'],
            'attachment' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $data = [
            'description' => $this->description,
            'value' => $this->value ?: null,
            'status' => $this->status,
        ];

        if ($this->attachment) {
            if ($this->order->attachment_path) {
                Storage::disk('public')->delete($this->order->attachment_path);
            }

            $data['attachment_path'] = $this->attachment->store('service-orders', 'public');
        }

        $this->order->update($data);
        $this->attachment = null;

        $this->dispatch('order-saved');
    }

    public function removeAttachment(): void
    {
        if ($this->order->attachment_path) {
            Storage::disk('public')->delete($this->order->attachment_path);
            $this->order->update(['attachment_path' => null]);
        }
    }

    public function deleteOrder()
    {
        if ($this->order->attachment_path) {
            Storage::disk('public')->delete($this->order->attachment_path);
        }

        $customer = $this->order->customer;
        $this->order->delete();

        return $this->redirectRoute('admin.customers.show', $customer, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.service-orders.show');
    }
}
