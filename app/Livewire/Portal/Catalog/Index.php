<?php

namespace App\Livewire\Portal\Catalog;

use App\Models\Customer;
use App\Models\DeliverySetting;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\AsaasClient;
use App\Support\DeliverySlotFinder;
use App\Support\HubTheme;
use App\Support\TenantContext;
use App\Support\WhatsAppNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Index extends Component
{
    /** 1 = carrinho, 2 = entrega, 3 = confirmação. */
    public int $step = 1;

    /** @var array<int, int> product_id => quantidade */
    public array $cart = [];

    /** Marca que o visitante apertou "Continuar" sem estar logado -- mostra o modal de identificação por cima do carrinho. */
    public bool $pendingCheckout = false;

    public string $identifyMode = 'new';

    public string $returningCpf = '';

    public string $identifyName = '';

    public string $identifyLastName = '';

    public string $identifyPhone = '';

    public string $identifyCpf = '';

    public bool $showViewOrdersModal = false;

    public string $viewOrdersCpf = '';

    /** 'retirada' ou 'entrega'. */
    public string $fulfillmentMethod = 'retirada';

    public ?string $selectedDate = null;

    public ?string $selectedSlotStartsAt = null;

    public string $deliveryAddressLine = '';

    public string $deliveryAddressNumber = '';

    public string $deliveryAddressNeighborhood = '';

    public string $deliveryAddressCity = '';

    public string $deliveryAddressState = '';

    public string $deliveryAddressZip = '';

    public ?Order $placedOrder = null;

    /** Product currently shown in the detail modal (gallery + full description), or null when closed. */
    public ?int $viewingProductId = null;

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('catalog'), 404);
    }

    public function viewProduct(int $productId): void
    {
        $this->viewingProductId = $productId;
    }

    public function closeProductModal(): void
    {
        $this->viewingProductId = null;
    }

    public function addToCart(int $productId): void
    {
        $product = Product::query()->where('active', true)->find($productId);

        if (! $product) {
            return;
        }

        $current = $this->cart[$productId] ?? 0;

        if ($current + 1 > $product->stock_quantity) {
            return;
        }

        $this->cart[$productId] = $current + 1;
    }

    public function decrementFromCart(int $productId): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }

        $this->cart[$productId]--;

        if ($this->cart[$productId] <= 0) {
            unset($this->cart[$productId]);
        }
    }

    public function removeFromCart(int $productId): void
    {
        unset($this->cart[$productId]);
    }

    public function backTo(int $step): void
    {
        $this->step = $step;
        $this->resetErrorBag();
    }

    /**
     * Same shape as Scheduling's book(): a not-yet-logged-in visitor gets a
     * quick identify modal right at the moment they commit, instead of a
     * separate login wall before ever seeing the catalog.
     */
    public function checkout(): void
    {
        if (empty($this->cart)) {
            $this->addError('cart', 'Seu carrinho está vazio.');

            return;
        }

        if (Auth::guard('portal')->check()) {
            $this->enterDeliveryStep(Customer::query()->find(Auth::guard('portal')->id()));

            return;
        }

        $this->pendingCheckout = true;
    }

    public function closeIdentifyModal(): void
    {
        $this->pendingCheckout = false;
        $this->resetErrorBag();
    }

    public function setIdentifyMode(string $mode): void
    {
        $this->identifyMode = $mode;
        $this->resetErrorBag();
    }

    public function openViewOrdersModal(): void
    {
        $this->showViewOrdersModal = true;
        $this->resetErrorBag();
    }

    public function closeViewOrdersModal(): void
    {
        $this->showViewOrdersModal = false;
        $this->reset('viewOrdersCpf');
        $this->resetErrorBag();
    }

    public function viewMyOrders()
    {
        $this->validate(['viewOrdersCpf' => ['required', 'string']], [], ['viewOrdersCpf' => 'CPF']);

        $customer = $this->lookupByCpf($this->viewOrdersCpf, 'viewOrdersCpf');

        if ($customer === false) {
            return;
        }

        if (! $customer) {
            $this->addError('viewOrdersCpf', 'Não encontramos esse CPF.');

            return;
        }

        Auth::guard('portal')->login($customer);
        session()->regenerate();

        return $this->redirectRoute('portal.orders.index', navigate: true);
    }

    public function confirmReturning(): void
    {
        $this->validate(['returningCpf' => ['required', 'string']], [], ['returningCpf' => 'CPF']);

        $customer = $this->lookupByCpf($this->returningCpf, 'returningCpf');

        if ($customer === false) {
            return;
        }

        if (! $customer) {
            $this->addError('returningCpf', 'Não encontramos esse CPF. Se é sua primeira vez aqui, use "Sou novo por aqui".');

            return;
        }

        $this->loginAndProceed($customer);
    }

    public function confirmIdentity(): void
    {
        $this->validate([
            'identifyName' => ['required', 'string', 'max:255'],
            'identifyLastName' => ['required', 'string', 'max:255'],
            'identifyPhone' => ['required', 'string', 'max:30'],
            'identifyCpf' => ['required', 'string'],
        ], [], [
            'identifyName' => 'nome',
            'identifyLastName' => 'sobrenome',
            'identifyPhone' => 'telefone',
            'identifyCpf' => 'CPF',
        ]);

        $customer = $this->lookupByCpf($this->identifyCpf, 'identifyCpf');

        if ($customer === false) {
            return;
        }

        if (! $customer) {
            $cpf = preg_replace('/\D/', '', $this->identifyCpf);

            $customer = Customer::query()->create([
                'name' => trim("{$this->identifyName} {$this->identifyLastName}"),
                'phone' => preg_replace('/\D/', '', $this->identifyPhone),
                'cpf' => $cpf,
            ]);
        }

        $this->loginAndProceed($customer);
    }

    /**
     * @return Customer|null|false false means validation/rate-limit already handled, stop
     */
    private function lookupByCpf(string $rawCpf, string $errorField): Customer|null|false
    {
        $cpf = preg_replace('/\D/', '', $rawCpf);

        if (strlen($cpf) !== 11) {
            $this->addError($errorField, 'CPF deve ter 11 dígitos.');

            return false;
        }

        $throttleKey = 'portal-catalog-cpf:'.$cpf.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError($errorField, 'Muitas tentativas. Tente novamente em alguns minutos.');

            return false;
        }

        RateLimiter::hit($throttleKey, 60);

        $customer = Customer::query()
            ->where('tenant_id', TenantContext::current()->id)
            ->where('cpf', $cpf)
            ->first();

        if ($customer) {
            RateLimiter::clear($throttleKey);
        }

        return $customer;
    }

    private function loginAndProceed(Customer $customer): void
    {
        Auth::guard('portal')->login($customer);
        session()->regenerate();

        $this->pendingCheckout = false;
        $this->enterDeliveryStep($customer);
    }

    private function enterDeliveryStep(Customer $customer): void
    {
        $this->deliveryAddressLine = (string) $customer->address_line;
        $this->deliveryAddressNumber = (string) $customer->address_number;
        $this->deliveryAddressNeighborhood = (string) $customer->address_neighborhood;
        $this->deliveryAddressCity = (string) $customer->address_city;
        $this->deliveryAddressState = (string) $customer->address_state;
        $this->deliveryAddressZip = (string) $customer->address_zip;

        $this->step = 2;
    }

    public function selectFulfillmentMethod(string $method): void
    {
        $this->fulfillmentMethod = $method;
        $this->resetErrorBag();
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
        $this->selectedSlotStartsAt = null;
    }

    public function selectSlot(string $startsAt): void
    {
        $this->selectedSlotStartsAt = $startsAt;
    }

    public function continueToConfirmation(): void
    {
        if ($this->fulfillmentMethod === 'entrega') {
            $this->validate([
                'selectedSlotStartsAt' => ['required'],
                'deliveryAddressLine' => ['required', 'string', 'max:255'],
                'deliveryAddressNumber' => ['required', 'string', 'max:20'],
                'deliveryAddressNeighborhood' => ['required', 'string', 'max:255'],
                'deliveryAddressCity' => ['required', 'string', 'max:255'],
                'deliveryAddressState' => ['required', 'string', 'max:2'],
                'deliveryAddressZip' => ['required', 'string', 'max:20'],
            ], [
                'selectedSlotStartsAt.required' => 'Escolha um horário de entrega.',
            ], [
                'deliveryAddressLine' => 'endereço', 'deliveryAddressNumber' => 'número',
                'deliveryAddressNeighborhood' => 'bairro', 'deliveryAddressCity' => 'cidade',
                'deliveryAddressState' => 'estado', 'deliveryAddressZip' => 'CEP',
            ]);
        }

        $this->step = 3;
    }

    /**
     * Locks each cart product row before checking stock so two concurrent
     * checkouts can't both succeed on the last unit; throws (rolling back
     * the whole order) the moment any single item can't be fulfilled.
     */
    public function placeOrder(WhatsAppNotifier $notifier): void
    {
        $customer = Customer::query()->find(Auth::guard('portal')->id());

        if (! $customer || empty($this->cart)) {
            return;
        }

        try {
            DB::transaction(function () use ($customer) {
                $tenant = TenantContext::current();
                $total = 0;
                $lines = [];

                foreach ($this->cart as $productId => $quantity) {
                    $product = Product::query()->where('id', $productId)->lockForUpdate()->first();

                    if (! $product || ! $product->active || $quantity > $product->stock_quantity) {
                        throw new \RuntimeException("Estoque insuficiente para \"{$product?->name}\". Ajuste o carrinho e tente de novo.");
                    }

                    $product->decrement('stock_quantity', $quantity);
                    $lines[] = ['product' => $product, 'quantity' => $quantity];
                    $total += (float) $product->price * $quantity;
                }

                $isDelivery = $this->fulfillmentMethod === 'entrega';

                $order = Order::query()->create([
                    'customer_id' => $customer->id,
                    'status' => 'novo',
                    'total_amount' => $total,
                    'fulfillment_method' => $this->fulfillmentMethod,
                    'delivery_address_line' => $isDelivery ? $this->deliveryAddressLine : null,
                    'delivery_address_number' => $isDelivery ? $this->deliveryAddressNumber : null,
                    'delivery_address_neighborhood' => $isDelivery ? $this->deliveryAddressNeighborhood : null,
                    'delivery_address_city' => $isDelivery ? $this->deliveryAddressCity : null,
                    'delivery_address_state' => $isDelivery ? $this->deliveryAddressState : null,
                    'delivery_address_zip' => $isDelivery ? $this->deliveryAddressZip : null,
                    'scheduled_slot_starts_at' => $isDelivery ? Carbon::parse($this->selectedSlotStartsAt) : null,
                    'scheduled_slot_ends_at' => $isDelivery
                        ? Carbon::parse($this->selectedSlotStartsAt)->addMinutes(
                            DeliverySetting::query()->first()?->slot_duration_minutes ?? 120
                        )
                        : null,
                ]);

                if ($isDelivery) {
                    // Single editable form, prefilled from the saved profile
                    // -- whatever the customer submits here also becomes
                    // their new saved address, rather than a separate
                    // "ship to a different address" branch.
                    $customer->update([
                        'address_line' => $this->deliveryAddressLine,
                        'address_number' => $this->deliveryAddressNumber,
                        'address_neighborhood' => $this->deliveryAddressNeighborhood,
                        'address_city' => $this->deliveryAddressCity,
                        'address_state' => $this->deliveryAddressState,
                        'address_zip' => $this->deliveryAddressZip,
                    ]);
                }

                foreach ($lines as $position => $line) {
                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'product_id' => $line['product']->id,
                        'product_name' => $line['product']->name,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['product']->price,
                        'position' => $position,
                    ]);
                }

                $invoice = Invoice::query()->create([
                    'customer_id' => $customer->id,
                    'order_id' => $order->id,
                    'amount' => $total,
                    'due_date' => now(),
                    'status' => 'pendente',
                ]);

                if ($tenant->hasAsaasConfigured()) {
                    try {
                        // 'UNDEFINED' lets the customer pick PIX or boleto on
                        // Asaas's own hosted page -- there's no lojista here
                        // to choose a billing type on the customer's behalf.
                        $invoice->update(AsaasClient::for($tenant)->createCharge($invoice, 'UNDEFINED'));
                    } catch (\Throwable $e) {
                        Log::warning('Falha ao criar cobrança Asaas pro pedido: '.$e->getMessage());
                    }
                }

                $order->update(['invoice_id' => $invoice->id]);

                $this->placedOrder = $order->fresh(['items', 'invoice']);
            });
        } catch (\RuntimeException $e) {
            $this->addError('cart', $e->getMessage());
            $this->step = 1;

            return;
        }

        $this->cart = [];

        if ($customer->phone) {
            $notifier->send(TenantContext::current(), $customer->phone, $this->orderConfirmationMessage($customer));
        }
    }

    private function orderConfirmationMessage(Customer $customer): string
    {
        $order = $this->placedOrder;
        $itemCount = $order->items->sum('quantity');
        $total = number_format($order->total_amount, 2, ',', '.');

        $fulfillmentLine = $order->isDelivery()
            ? sprintf(
                'Entrega prevista pra %s às %s, em %s, %s.',
                $order->scheduled_slot_starts_at->translatedFormat('d/m'),
                $order->scheduled_slot_starts_at->format('H:i'),
                $order->delivery_address_line,
                $order->delivery_address_number,
            )
            : 'Você escolheu retirar na loja.';

        $paymentLine = $order->invoice?->asaas_payment_link
            ? "Pague por aqui: {$order->invoice->asaas_payment_link}"
            : 'A gente combina o pagamento com você.';

        return sprintf(
            "Olá, %s! Seu pedido foi confirmado: %d item(ns), total R$ %s. %s %s",
            explode(' ', $customer->name)[0],
            $itemCount,
            $total,
            $fulfillmentLine,
            $paymentLine,
        );
    }

    public function render(DeliverySlotFinder $slotFinder)
    {
        $products = Product::query()->where('active', true)->orderBy('position')->get();

        $cartLines = collect($this->cart)->map(function ($quantity, $productId) use ($products) {
            $product = $products->firstWhere('id', $productId);

            return $product ? ['product' => $product, 'quantity' => $quantity, 'subtotal' => $product->price * $quantity] : null;
        })->filter()->values();

        $deliverySettings = DeliverySetting::query()->first();
        $deliveryAvailable = $deliverySettings?->hasConfiguredWindows() ?? false;

        $slotsByDate = [];
        $periodsForSelectedDate = [];

        if ($this->step === 2 && $this->fulfillmentMethod === 'entrega' && $deliverySettings) {
            $slotsByDate = $slotFinder->availableSlots($deliverySettings);

            if ($this->selectedDate === null || ! isset($slotsByDate[$this->selectedDate])) {
                $this->selectedDate = array_key_first($slotsByDate);
            }

            if ($this->selectedDate) {
                $periodsForSelectedDate = $slotFinder->groupByPeriod($slotsByDate[$this->selectedDate]);
            }
        }

        return view('livewire.portal.catalog.index', [
            'theme' => HubTheme::current(),
            'products' => $products,
            'cartLines' => $cartLines,
            'cartTotal' => $cartLines->sum('subtotal'),
            'cartCount' => $cartLines->sum('quantity'),
            'deliveryAvailable' => $deliveryAvailable,
            'slotsByDate' => $slotsByDate,
            'periodsForSelectedDate' => $periodsForSelectedDate,
            'selectedSlotLabel' => $this->selectedSlotStartsAt
                ? Carbon::parse($this->selectedSlotStartsAt)->translatedFormat('d/m \à\s H:i')
                : null,
            'viewingProduct' => $this->viewingProductId ? $products->firstWhere('id', $this->viewingProductId) : null,
        ]);
    }
}
