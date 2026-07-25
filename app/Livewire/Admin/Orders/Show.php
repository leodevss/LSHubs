<?php

namespace App\Livewire\Admin\Orders;

use App\Models\Order;
use App\Models\Product;
use App\Support\TenantContext;
use App\Support\WhatsAppNotifier;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Show extends Component
{
    public Order $order;

    public string $status = 'novo';

    /** Complete sentences the customer is told for each status, in the tone already used for booking/reschedule WhatsApp messages. */
    private const STATUS_MESSAGES = [
        'preparando' => 'Seu pedido já está sendo preparado.',
        'pronto' => 'Seu pedido está pronto! Pode vir retirar quando quiser.',
        'entregue' => 'Seu pedido foi entregue. Obrigado pela compra!',
        'cancelado' => 'Seu pedido foi cancelado. Qualquer dúvida, é só chamar a gente.',
    ];

    public function mount(Order $order): void
    {
        abort_unless(TenantContext::current()->hasModule('catalog'), 404);

        $this->order = $order->load(['customer', 'invoice', 'items']);
        $this->status = $order->status;
    }

    public function save(WhatsAppNotifier $notifier): void
    {
        $this->validate([
            'status' => ['required', 'in:novo,preparando,pronto,entregue,cancelado'],
        ]);

        $previousStatus = $this->order->status;

        // Cancelling gives back whatever stock this order reserved at
        // checkout -- but only once, so toggling back and forth between
        // statuses can't be used to duplicate stock.
        if ($this->status === 'cancelado' && $previousStatus !== 'cancelado') {
            foreach ($this->order->items as $item) {
                if ($item->product_id) {
                    Product::query()->where('id', $item->product_id)->increment('stock_quantity', $item->quantity);
                }
            }
        }

        $this->order->update(['status' => $this->status]);

        if ($this->status !== $previousStatus && $this->order->customer?->phone) {
            $this->notifyCustomer($notifier);
        }

        $this->dispatch('order-saved');
    }

    private function notifyCustomer(WhatsAppNotifier $notifier): void
    {
        $phrase = self::STATUS_MESSAGES[$this->status] ?? null;

        if (! $phrase) {
            return;
        }

        // Retirada vs entrega changes the "pronto" wording (retirar na loja
        // vs sair pra entrega) -- the flat lookup above covers pickup, this
        // swaps it in when this particular order is a delivery.
        if ($this->status === 'pronto' && $this->order->isDelivery()) {
            $phrase = 'Seu pedido está pronto e sai pra entrega em breve!';
        }

        $message = sprintf(
            'Olá, %s! %s',
            explode(' ', $this->order->customer->name)[0],
            $phrase,
        );

        $notifier->send(TenantContext::current(), $this->order->customer->phone, $message);
    }

    public function render()
    {
        return view('livewire.admin.orders.show');
    }
}
