<?php

namespace App\Livewire\Admin\ServiceOrders;

use App\Models\ServiceOrder;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    /** todas | aberta | em_andamento | concluida | cancelada */
    #[Url(as: 'status')]
    public string $status = 'todas';

    #[Url(as: 'q')]
    public string $search = '';

    public int $perPage = 30;

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('service_orders'), 404);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'search'], true)) {
            $this->perPage = 30;
        }
    }

    public function loadMore(): void
    {
        $this->perPage += 30;
    }

    public function render()
    {
        $search = trim($this->search);
        $number = (int) ltrim($search, '#');

        $base = ServiceOrder::query()->when($search !== '', fn ($q) => $q->where(function ($w) use ($search, $number) {
            $w->where('description', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            if ($number > 0) {
                $w->orWhere('id', $number);
            }
        }));

        $filtered = (clone $base)->when($this->status !== 'todas', fn ($q) => $q->where('status', $this->status));
        $total = (clone $filtered)->count();
        $counts = (clone $base)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('livewire.admin.service-orders.index', [
            'serviceOrders' => $filtered->with('customer')->latest()->limit($this->perPage)->get(),
            'counts' => ['todas' => $counts->sum()] + $counts->all(),
            'hasMore' => $total > $this->perPage,
        ]);
    }
}
