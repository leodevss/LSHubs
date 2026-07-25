<?php

namespace App\Livewire\Admin\Quotes;

use App\Models\Quote;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Show extends Component
{
    public Quote $quote;

    public function mount(Quote $quote): void
    {
        abort_unless(TenantContext::current()->hasModule('service_orders'), 404);

        $this->quote = $quote->load('items', 'customer');
    }

    public function deleteQuote()
    {
        $this->quote->delete();

        return $this->redirectRoute('admin.quotes.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.quotes.show');
    }
}
