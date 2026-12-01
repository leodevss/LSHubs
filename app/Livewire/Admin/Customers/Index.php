<?php

namespace App\Livewire\Admin\Customers;

use App\Models\Customer;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    /** Nome, CPF ou telefone. */
    #[Url(as: 'q')]
    public string $search = '';

    /** todos | ativos | inativos | devendo */
    #[Url(as: 'filtro')]
    public string $status = 'todos';

    /** recentes | nome */
    #[Url(as: 'ordem')]
    public string $sort = 'recentes';

    /** Carregamento aos poucos, conforme a pessoa rola a página. */
    public int $perPage = 30;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'sort'], true)) {
            $this->perPage = 30;
        }
    }

    public function loadMore(): void
    {
        $this->perPage += 30;
    }

    private function overdue(Builder $q): Builder
    {
        return $q->whereHas('invoices', fn ($i) => $i->whereIn('status', ['pendente', 'atrasado'])->whereDate('due_date', '<', today()));
    }

    public function render()
    {
        $hasInvoicing = TenantContext::current()->hasModule('invoicing');
        $search = trim($this->search);
        $digits = preg_replace('/\D/', '', $search);

        $base = Customer::query()->when($search !== '', fn ($q) => $q->where(function ($w) use ($search, $digits) {
            $w->where('name', 'like', "%{$search}%");
            if (strlen($digits) >= 3) {
                $w->orWhere('cpf', 'like', "%{$digits}%")->orWhere('phone', 'like', "%{$digits}%");
            }
        }));

        $filtered = (clone $base)
            ->when($this->status === 'ativos', fn ($q) => $q->where('active', true))
            ->when($this->status === 'inativos', fn ($q) => $q->where('active', false))
            ->when($this->status === 'devendo' && $hasInvoicing, fn ($q) => $this->overdue($q));

        $total = (clone $filtered)->count();

        $customers = $filtered
            ->when($hasInvoicing, fn ($q) => $q
                ->withSum(['invoices as overdue_amount' => fn ($i) => $i->whereIn('status', ['pendente', 'atrasado'])->whereDate('due_date', '<', today())], 'amount')
                ->withCount(['invoices as open_count' => fn ($i) => $i->whereIn('status', ['pendente', 'atrasado'])]))
            ->when($this->sort === 'nome', fn ($q) => $q->orderBy('name'), fn ($q) => $q->latest())
            ->limit($this->perPage)
            ->get();

        return view('livewire.admin.customers.index', [
            'customers' => $customers,
            'hasInvoicing' => $hasInvoicing,
            'hasMore' => $total > $this->perPage,
            'totalCount' => Customer::query()->count(),
            'counts' => array_filter([
                'todos' => (clone $base)->count(),
                'ativos' => (clone $base)->where('active', true)->count(),
                'inativos' => (clone $base)->where('active', false)->count(),
                'devendo' => $hasInvoicing ? $this->overdue(clone $base)->count() : null,
            ], fn ($v) => $v !== null),
        ]);
    }
}
