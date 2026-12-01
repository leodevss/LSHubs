<?php

namespace App\Livewire\Portal\Catalog;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Customer;
use App\Models\DeliverySetting;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\AsaasClient;
use App\Support\DeliverySlotFinder;
use App\Support\GeoDistance;
use App\Support\GoogleMapsLink;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal', ['wide' => true])]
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

    public string $deliveryComplement = '';

    public string $deliveryAddressNeighborhood = '';

    public string $deliveryAddressCity = '';

    public string $deliveryAddressState = '';

    public string $deliveryAddressZip = '';

    /** Link do Google Maps da localização de entrega -- opcional, só usado se a loja tiver faixas de frete configuradas. */
    public string $deliveryMapsUrl = '';

    /** Preenchidos pelo navegador (geolocalização) quando o cliente autoriza -- tomam prioridade sobre o link colado. */
    public ?float $deviceLatitude = null;

    public ?float $deviceLongitude = null;

    public bool $locationPermissionDenied = false;

    public ?float $deliveryFee = null;

    public ?float $deliveryDistanceKm = null;

    public ?float $deliveryLatitude = null;

    public ?float $deliveryLongitude = null;

    public ?Order $placedOrder = null;

    /** Product currently shown in the detail modal (gallery + full description), or null when closed. */
    public ?int $viewingProductId = null;

    public string $search = '';

    /** BTU capacity as a string (e.g. "9000"), extracted from product names -- '' means no filter. */
    public string $btuFilter = '';

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('catalog'), 404);

        // Link direto pra um produto (ex.: card de produto no Hub): já abre a ficha dele.
        $productId = (int) request()->query('produto');
        if ($productId && Product::query()->whereKey($productId)->where('active', true)->exists()) {
            $this->viewingProductId = $productId;
        }
    }

    public function viewProduct(int $productId): void
    {
        $this->viewingProductId = $productId;
    }

    public function setBtuFilter(string $btu): void
    {
        $this->btuFilter = $this->btuFilter === $btu ? '' : $btu;
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'btuFilter');
    }

    public function closeProductModal(): void
    {
        $this->viewingProductId = null;
    }

    public function addToCart(int $productId): void
    {
        // Showcase-only catalogs (no prices, no checkout) never accept cart
        // additions -- guarded here too, not just by hiding the "Adicionar"
        // button, since a direct wire call could otherwise bypass the UI.
        if (! TenantContext::current()->catalog_show_prices) {
            return;
        }

        $product = Product::query()->where('active', true)->find($productId);

        // Hide-price products are WhatsApp-only by design -- guard this
        // server-side too, not just by hiding the button, since the UI
        // never renders an "Adicionar" control for these at all.
        if (! $product || $product->hide_price) {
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
        if (! TenantContext::current()->catalog_show_prices) {
            return;
        }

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
        $this->deliveryComplement = (string) $customer->complemento;
        $this->deliveryAddressNeighborhood = (string) $customer->address_neighborhood;
        $this->deliveryAddressCity = (string) $customer->address_city;
        $this->deliveryAddressState = (string) $customer->address_state;
        $this->deliveryAddressZip = (string) $customer->address_zip;

        $this->step = 2;
    }

    public function selectFulfillmentMethod(string $method): void
    {
        $this->fulfillmentMethod = $method;
        $this->deliveryFee = null;
        $this->deliveryDistanceKm = null;
        $this->deviceLatitude = null;
        $this->deviceLongitude = null;
        $this->locationPermissionDenied = false;
        $this->resetErrorBag();
    }

    /**
     * Called from Alpine ($wire.useDeviceLocation(...)) once the browser's
     * own geolocation prompt resolves -- skips the "paste a Maps link"
     * round-trip entirely when the customer just grants permission instead.
     */
    public function useDeviceLocation(float $latitude, float $longitude): void
    {
        $this->locationPermissionDenied = false;
        $this->deviceLatitude = $latitude;
        $this->deviceLongitude = $longitude;
        $this->deliveryMapsUrl = '';
        $this->resetErrorBag('deliveryMapsUrl');

        $this->applyDeliveryCoordinates($latitude, $longitude);
    }

    public function locationPermissionWasDenied(): void
    {
        $this->locationPermissionDenied = true;
    }

    public function resetDeviceLocation(): void
    {
        $this->deviceLatitude = null;
        $this->deviceLongitude = null;
        $this->deliveryFee = null;
        $this->deliveryDistanceKm = null;
        $this->resetErrorBag('deliveryMapsUrl');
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
                'deliveryComplement' => ['nullable', 'string', 'max:255'],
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

            if (! $this->resolveDeliveryFee()) {
                return;
            }
        }

        $this->step = 3;
    }

    /**
     * Distance-based delivery fee is entirely opt-in: it only kicks in when
     * the store has both its own coordinates (set via the Hub's Google Maps
     * link, see HubSettings\Edit) and at least one fee tier configured --
     * otherwise this is a no-op and delivery stays free, same as before this
     * feature existed. Prefers the device's own geolocation (set via
     * useDeviceLocation() as soon as the browser prompt resolves) over the
     * pasted Maps link, and re-resolves the link here only if the customer
     * never granted location access. Without either, there's simply no fee
     * to add (the lojista sorts delivery out directly with the customer).
     *
     * @return bool false means a blocking error was added (out of range) -- caller should stop
     */
    private function resolveDeliveryFee(): bool
    {
        if ($this->deviceLatitude !== null && $this->deviceLongitude !== null) {
            return $this->applyDeliveryCoordinates($this->deviceLatitude, $this->deviceLongitude, 'deliveryMapsUrl');
        }

        $this->deliveryFee = null;
        $this->deliveryDistanceKm = null;
        $this->deliveryLatitude = null;
        $this->deliveryLongitude = null;

        if (! $this->deliveryMapsUrl) {
            return true;
        }

        $coordinates = GoogleMapsLink::resolve($this->deliveryMapsUrl);

        if (! $coordinates['latitude']) {
            $this->addError('deliveryMapsUrl', 'Não conseguimos identificar essa localização. Confira o link e tente de novo.');

            return false;
        }

        return $this->applyDeliveryCoordinates($coordinates['latitude'], $coordinates['longitude'], 'deliveryMapsUrl');
    }

    /**
     * @return bool false means a blocking error was added (out of range) -- caller should stop
     */
    private function applyDeliveryCoordinates(float $latitude, float $longitude, string $errorField = 'deliveryMapsUrl'): bool
    {
        $this->deliveryFee = null;
        $this->deliveryDistanceKm = null;
        $this->deliveryLatitude = null;
        $this->deliveryLongitude = null;

        $tenant = TenantContext::current();
        $settings = DeliverySetting::query()->first();

        if (! $tenant->hasCoordinates() || ! $settings?->hasFeeTiers()) {
            return true;
        }

        $km = GeoDistance::kmBetween(
            (float) $tenant->latitude,
            (float) $tenant->longitude,
            $latitude,
            $longitude,
        );

        $tier = $settings->feeForDistance($km);

        if (! $tier) {
            $this->addError($errorField, 'Esse endereço está fora da nossa área de entrega.');

            return false;
        }

        $this->deliveryFee = $tier['fee'];
        $this->deliveryDistanceKm = round($km, 2);
        $this->deliveryLatitude = $latitude;
        $this->deliveryLongitude = $longitude;

        return true;
    }

    /**
     * Locks each cart product row before checking stock so two concurrent
     * checkouts can't both succeed on the last unit; throws (rolling back
     * the whole order) the moment any single item can't be fulfilled.
     */
    public function placeOrder(): void
    {
        if (! TenantContext::current()->catalog_show_prices) {
            return;
        }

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
                $deliveryFee = $isDelivery ? (float) ($this->deliveryFee ?? 0) : 0;
                $total += $deliveryFee;

                $order = Order::query()->create([
                    'customer_id' => $customer->id,
                    'status' => 'novo',
                    'total_amount' => $total,
                    'fulfillment_method' => $this->fulfillmentMethod,
                    'delivery_address_line' => $isDelivery ? $this->deliveryAddressLine : null,
                    'delivery_address_number' => $isDelivery ? $this->deliveryAddressNumber : null,
                    'delivery_complement' => $isDelivery ? ($this->deliveryComplement ?: null) : null,
                    'delivery_address_neighborhood' => $isDelivery ? $this->deliveryAddressNeighborhood : null,
                    'delivery_address_city' => $isDelivery ? $this->deliveryAddressCity : null,
                    'delivery_address_state' => $isDelivery ? $this->deliveryAddressState : null,
                    'delivery_address_zip' => $isDelivery ? $this->deliveryAddressZip : null,
                    'delivery_latitude' => $isDelivery ? $this->deliveryLatitude : null,
                    'delivery_longitude' => $isDelivery ? $this->deliveryLongitude : null,
                    'delivery_fee' => $deliveryFee,
                    'delivery_distance_km' => $isDelivery ? $this->deliveryDistanceKm : null,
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
                        'complemento' => $this->deliveryComplement ?: null,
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

                \App\Models\AdminNotification::notify('order',
                    'Pedido novo de '.\App\Support\WhatsAppVoice::firstName((string) $customer->name),
                    'R$ '.number_format($total, 2, ',', '.').' · '.($isDelivery ? 'entrega' : 'retirada'),
                    route('admin.orders.show', $order, false));

                $this->placedOrder = $order->fresh(['items', 'invoice']);
            });
        } catch (\RuntimeException $e) {
            $this->addError('cart', $e->getMessage());
            $this->step = 1;

            return;
        }

        $this->cart = [];

        if ($customer->phone) {
            SendWhatsAppMessage::dispatch(TenantContext::current(), $customer->phone, $this->orderConfirmationMessage($customer));
        }
    }

    private function orderConfirmationMessage(Customer $customer): string
    {
        $order = $this->placedOrder;
        $itemCount = $order->items->sum('quantity');
        $total = number_format($order->total_amount, 2, ',', '.');

        $fulfillmentLine = $order->isDelivery()
            ? sprintf(
                'Entrega prevista pra %s às %s, em %s, %s%s.',
                $order->scheduled_slot_starts_at->translatedFormat('d/m'),
                $order->scheduled_slot_starts_at->format('H:i'),
                $order->delivery_address_line,
                $order->delivery_address_number,
                $order->delivery_complement ? " ({$order->delivery_complement})" : '',
            )
            : 'Você escolheu retirar na loja.';

        $paymentLine = $order->invoice?->asaas_payment_link
            ? "Pague por aqui: {$order->invoice->asaas_payment_link}"
            : 'A gente combina o pagamento com você.';

        return \App\Support\WhatsAppVoice::opening(TenantContext::current(), $customer->name)."\n\n"
            .sprintf('Seu pedido #%d foi confirmado: %d item(ns), total de *R$ %s*.', $order->id, $itemCount, $total)."\n"
            .$fulfillmentLine."\n\n"
            .$paymentLine."\n\n"
            .'Qualquer dúvida, é só responder esta mensagem.';
    }

    public function render(DeliverySlotFinder $slotFinder)
    {
        $catalogShowPrices = (bool) TenantContext::current()->catalog_show_prices;

        // Whether a given product shows its price (vs. "Sob consulta") is
        // each product's own choice (Product::hide_price), independent of
        // this tenant-wide setting -- catalogShowPrices only decides
        // whether the cart/checkout UI exists at all, not price visibility.
        // A showcase-mode tenant can still show real prices with a
        // "Comprar no WhatsApp" CTA on some products and "Sob consulta" on
        // others.
        $allActiveProducts = Product::query()->where('active', true)->orderBy('position')->get();

        // Search/BTU filter only narrow what's shown in the grid -- cart
        // resolution below always looks products up in the full,
        // unfiltered list, so typing a search doesn't make an
        // already-added item vanish from the cart summary.
        $products = $allActiveProducts
            ->when($this->search !== '', fn ($c) => $c->filter(fn (Product $p) => str_contains(mb_strtolower($p->name), mb_strtolower($this->search))))
            ->when($this->btuFilter !== '', fn ($c) => $c->filter(fn (Product $p) => str_contains($p->name, $this->btuFilter)))
            ->values();

        // BTU capacities available across the whole catalog (not just what's
        // currently filtered in) -- pulled from each product's own name
        // (e.g. "Ar Condicionado 12000 Btus") since there's no separate
        // "capacity" field, so the filter chips always reflect real stock.
        $btuOptions = $allActiveProducts
            ->map(function (Product $p) {
                preg_match('/(\d{4,5})\s*btu/i', $p->name, $matches);

                return $matches[1] ?? null;
            })
            ->filter()
            ->unique()
            ->sort()
            ->values();

        // Aparelhos com capacidade no nome ("Split 12000 Btus") -- é o que o
        // "Peça ao Léo" usa pra indicar o ideal pro ambiente do cliente.
        $climateProducts = $allActiveProducts->map(function (Product $p) {
            if (! preg_match('/(\d{1,2})[.\s]?(\d{3})\s*btu/i', $p->name, $m)) {
                return null;
            }

            return [
                'id' => $p->id,
                'name' => $p->name,
                'btu' => (int) ($m[1].$m[2]),
                'price' => $p->hide_price ? null : (float) $p->price,
                'thumb' => $p->photoThumbUrl(),
                'inverter' => str_contains(mb_strtolower($p->name.' '.$p->description), 'inverter'),
                'soldOut' => $p->stock_quantity !== null && $p->stock_quantity <= 0,
            ];
        })->filter()->values();

        $cartLines = collect($this->cart)->map(function ($quantity, $productId) use ($allActiveProducts) {
            $product = $allActiveProducts->firstWhere('id', $productId);

            return $product ? ['product' => $product, 'quantity' => $quantity, 'subtotal' => $product->price * $quantity] : null;
        })->filter()->values();

        $deliverySettings = DeliverySetting::query()->first();
        $deliveryAvailable = $deliverySettings?->hasConfiguredWindows() ?? false;
        $deliveryFeeAvailable = ($deliverySettings?->hasFeeTiers() ?? false) && TenantContext::current()->hasCoordinates();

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
            'catalogShowPrices' => $catalogShowPrices,
            'products' => $products,
            'totalActiveProductCount' => $allActiveProducts->count(),
            'btuOptions' => $btuOptions,
            'climateProducts' => $climateProducts,
            'cartLines' => $cartLines,
            'cartTotal' => $cartLines->sum('subtotal'),
            'cartCount' => $cartLines->sum('quantity'),
            'deliveryAvailable' => $deliveryAvailable,
            'deliveryFeeAvailable' => $deliveryFeeAvailable,
            'slotsByDate' => $slotsByDate,
            'periodsForSelectedDate' => $periodsForSelectedDate,
            'selectedSlotLabel' => $this->selectedSlotStartsAt
                ? Carbon::parse($this->selectedSlotStartsAt)->translatedFormat('d/m \à\s H:i')
                : null,
            'viewingProduct' => $this->viewingProductId ? $allActiveProducts->firstWhere('id', $this->viewingProductId) : null,
        ]);
    }
}
