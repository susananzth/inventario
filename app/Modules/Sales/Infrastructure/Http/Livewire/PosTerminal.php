<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Promotions\Domain\Models\Combo;
use App\Modules\Promotions\Domain\Models\Coupon;
use App\Modules\Sales\Application\Actions\CreateSaleAction;
use App\Modules\Sales\Application\Actions\OpenRegisterAction;
use App\Modules\Sales\Application\Actions\PriceCartAction;
use App\Modules\Sales\Application\DTOs\PricedCart;
use App\Modules\Sales\Application\DTOs\SaleData;
use App\Modules\Sales\Application\DTOs\SaleItemData;
use App\Modules\Sales\Application\DTOs\SalePaymentData;
use App\Modules\Sales\Domain\Models\CashRegister;
use App\Modules\Sales\Domain\Models\CashRegisterSession;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Application\Contracts\FiscalDocumentIssuer;
use App\Shared\Application\Contracts\QuickProductCreator;
use App\Shared\Application\DTOs\CompanySettings;
use App\Shared\Application\DTOs\FiscalSaleData;
use App\Shared\Domain\ValueObjects\CustomerDocument;
use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Support\RequiresPermission;
use App\Shared\Infrastructure\Tenancy\TenantRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * @property-read PricedCart $priced
 * @property-read CashRegisterSession|null $activeSession
 * @property-read Collection<int, CashRegister> $availableRegisters
 * @property-read Collection<int, Variant|Combo> $catalog
 * @property-read bool $fiscalEnabled
 */
#[Layout('components.layouts.app')]
final class PosTerminal extends Component
{
    use RequiresPermission;

    private const array PAYMENT_METHODS = ['efectivo', 'tarjeta', 'transferencia'];

    /** Turno de caja abierto del usuario. Bloqueado: el navegador no puede cambiarlo. */
    #[Locked]
    public ?int $sessionId = null;

    /**
     * Lo único que el navegador decide: qué producto y cuántas unidades.
     * Precios, descuentos, impuesto y total los calcula siempre el servidor.
     *
     * @var array<string, array{type: string, id: int, quantity: float|int|string}>
     */
    public array $cart = [];

    /** @var list<array{method: string, amount: float|int|string}> */
    public array $payments = [];

    public bool $showPaymentModal = false;

    public string $searchQuery = '';

    public ?string $couponCode = null;

    /** Alta rápida de un producto que no está en el catálogo, sin salir de la venta. */
    public bool $showQuickCreate = false;

    public string $quickName = '';

    public string $quickPrice = '';

    public string $quickBarcode = '';

    /** Apertura de caja dentro del mismo flujo del POS. */
    public ?int $registerId = null;

    public string $openingAmount = '0.00';

    public ?string $appliedCoupon = null;

    /** Clave única del intento de cobro: evita ventas duplicadas por doble toque. */
    #[Locked]
    public string $checkoutKey = '';

    /** Comprobante pedido: '' (ninguno), boleta o factura. */
    public string $receiptType = '';

    public string $customerDocType = CustomerDocument::NONE;

    public string $customerDocNumber = '';

    public string $customerName = '';

    public string $customerAddress = '';

    public function mount(): void
    {
        $this->requirePermission('sales.pos.view');

        $this->sessionId = CashRegisterSession::where('user_id', auth()->id())
            ->whereNull('closed_at')
            ->value('id');

        $this->checkoutKey = (string) Str::uuid();
        $this->payments = [['method' => 'efectivo', 'amount' => 0]];
    }

    #[Computed]
    public function activeSession(): ?CashRegisterSession
    {
        if ($this->sessionId === null) {
            return null;
        }

        return CashRegisterSession::with('cashRegister.branch')
            ->where('user_id', auth()->id())
            ->whereNull('closed_at')
            ->find($this->sessionId);
    }

    #[Computed]
    public function priced(): PricedCart
    {
        try {
            return resolve(PriceCartAction::class)->execute($this->cart, $this->appliedCoupon);
        } catch (ValidationException $e) {
            // Carrito manipulado o desactualizado (producto sin precio, cantidad inválida):
            // se vacía en vez de romper la pantalla.
            $this->addError('pos', (string) collect($e->errors())->flatten()->first());
            $this->cart = [];
            $this->appliedCoupon = null;

            return resolve(PriceCartAction::class)->execute([]);
        }
    }

    #[Computed]
    public function catalog(): Collection
    {
        $term = trim($this->searchQuery);
        $like = '%'.addcslashes($term, '%_\\').'%';

        $variants = Variant::with('product')
            ->when($term !== '', function ($query) use ($like, $term) {
                $query->where(function ($q) use ($like, $term) {
                    $q->whereHas('product', fn ($p) => $p->where('name', 'like', $like))
                        ->orWhere('sku', 'like', $like)
                        ->orWhere('barcode', $term);
                });
            })
            ->take(15)->get();

        $combos = Combo::where('is_active', true)
            ->when($term !== '', function ($query) use ($like) {
                $query->where('name', 'like', $like)->orWhere('sku', 'like', $like);
            })
            ->take(5)->get();

        return $variants->concat($combos);
    }

    public function addToCart(string $type, int $id): void
    {
        $this->resetErrorBag();

        if (! in_array($type, ['variant', 'combo'], true)) {
            return;
        }

        $key = "{$type}_{$id}";
        $next = $this->cart;
        $next[$key] = [
            'type' => $type,
            'id' => $id,
            'quantity' => (float) ($next[$key]['quantity'] ?? 0) + 1,
        ];

        $this->tryReplaceCart($next);
    }

    /**
     * Código leído con la pistola, la cámara o escrito y confirmado con Enter.
     * Solo coincidencia exacta de código de barras, SKU o QR; si no hay, se avisa.
     */
    public function scanCode(string $code): void
    {
        $code = trim($code);

        if ($code === '') {
            return;
        }

        $variantId = Variant::query()
            ->where(fn ($q) => $q->where('barcode', $code)->orWhere('sku', $code)->orWhere('qr_code', $code))
            ->value('id');

        if ($variantId === null) {
            $this->resetErrorBag();
            $this->addError('pos', "No hay ningún producto con el código {$code}.");

            return;
        }

        $this->searchQuery = '';
        $this->addToCart('variant', (int) $variantId);
    }

    public function openQuickCreate(): void
    {
        $this->requirePermission('catalog.products.create');
        $this->resetErrorBag();
        $this->quickName = trim($this->searchQuery);
        $this->quickBarcode = ctype_digit($this->quickName) && strlen($this->quickName) >= 6 ? $this->quickName : '';
        $this->quickName = $this->quickBarcode !== '' ? '' : $this->quickName;
        $this->quickPrice = '';
        $this->showQuickCreate = true;
    }

    public function quickCreate(QuickProductCreator $creator): void
    {
        $this->requirePermission('catalog.products.create');

        $this->validate([
            'quickName' => ['required', 'string', 'max:150'],
            'quickPrice' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'quickBarcode' => ['nullable', 'string', 'max:64', TenantRule::unique('variants', 'barcode')],
        ], [], ['quickName' => 'nombre', 'quickPrice' => 'precio', 'quickBarcode' => 'código de barras']);

        $variantId = $creator->create($this->quickName, (float) $this->quickPrice, $this->quickBarcode ?: null);

        $this->showQuickCreate = false;
        $this->searchQuery = '';
        $this->addToCart('variant', $variantId);
    }

    public function openRegister(OpenRegisterAction $action): void
    {
        $this->requirePermission('sales.registers.manage');
        $this->resetErrorBag();

        $this->validate([
            'registerId' => ['required', TenantRule::exists('cash_registers')],
            'openingAmount' => ['required', 'numeric', 'min:0'],
        ], [], ['registerId' => 'caja', 'openingAmount' => 'monto inicial']);

        try {
            $register = CashRegister::findOrFail($this->registerId);
            $session = $action->execute($register, (int) auth()->id(), (float) $this->openingAmount);
            $this->sessionId = $session->id;
            unset($this->activeSession);
        } catch (ValidationException $e) {
            $this->addError('open', (string) collect($e->errors())->flatten()->first());
        }
    }

    /** Cajas activas de las sucursales del usuario, para abrir turno desde el POS. */
    #[Computed]
    public function availableRegisters(): Collection
    {
        return CashRegister::query()
            ->with('branch')
            ->whereIn('branch_id', auth()->user()->branches()->pluck('branch_id'))
            ->where('is_active', true)
            ->get();
    }

    /** Monto rápido para una línea de pago (botón «Exacto» o billete). */
    public function setPaymentAmount(int $index, float $amount): void
    {
        if (isset($this->payments[$index]) && $amount >= 0) {
            $this->payments[$index]['amount'] = round($amount, 2);
        }
    }

    public function removeFromCart(string $key): void
    {
        unset($this->cart[$key]);
        $this->refreshPrices();
    }

    public function incrementQuantity(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }

        $next = $this->cart;
        $next[$key]['quantity'] = (float) $next[$key]['quantity'] + 1;

        $this->tryReplaceCart($next);
    }

    public function decrementQuantity(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }

        $this->cart[$key]['quantity'] = (float) $this->cart[$key]['quantity'] - 1;

        if ($this->cart[$key]['quantity'] <= 0) {
            unset($this->cart[$key]);
        }

        $this->refreshPrices();
    }

    public function applyCoupon(): void
    {
        $this->resetErrorBag('coupon');
        $code = trim((string) $this->couponCode);

        if ($code === '') {
            return;
        }

        try {
            resolve(PriceCartAction::class)->execute($this->cart, $code);
            $this->appliedCoupon = $code;
        } catch (ValidationException $e) {
            $this->appliedCoupon = null;
            $this->addError('coupon', collect($e->errors())->flatten()->first());
        }

        $this->refreshPrices();
    }

    public function removeCoupon(): void
    {
        $this->couponCode = null;
        $this->appliedCoupon = null;
        $this->refreshPrices();
    }

    /** La empresa emite comprobantes electrónicos: el cobro ofrece boleta o factura. */
    #[Computed]
    public function fiscalEnabled(): bool
    {
        return resolve(FiscalDocumentIssuer::class)->isEnabled();
    }

    /** Con «comprobante en todas las ventas» no se puede cobrar sin boleta o factura. */
    public function receiptRequired(): bool
    {
        return $this->fiscalEnabled
            && resolve(CompanySettingsProvider::class)->current()->receiptMode === CompanySettings::RECEIPT_ALWAYS;
    }

    public function setReceiptType(string $type): void
    {
        if (! in_array($type, ['', FiscalSaleData::RECEIPT_BOLETA, FiscalSaleData::RECEIPT_FACTURA], true)
            || ($type === '' && $this->receiptRequired())) {
            return;
        }

        $this->receiptType = $type;
        $this->customerDocType = match ($type) {
            FiscalSaleData::RECEIPT_FACTURA => CustomerDocument::RUC,
            FiscalSaleData::RECEIPT_BOLETA => $this->customerDocType === CustomerDocument::RUC ? CustomerDocument::NONE : $this->customerDocType,
            default => CustomerDocument::NONE,
        };
        $this->resetErrorBag('customer');
    }

    public function openPayment(): void
    {
        if ($this->cart === []) {
            return;
        }

        if ($this->receiptType === '' && $this->receiptRequired()) {
            $this->setReceiptType(FiscalSaleData::RECEIPT_BOLETA);
        }

        $this->payments = [['method' => 'efectivo', 'amount' => $this->priced->totals->finalTotal->toFloat()]];
        $this->showPaymentModal = true;
    }

    public function addPaymentLine(string $method = 'efectivo'): void
    {
        $this->payments[] = ['method' => $method, 'amount' => 0];
    }

    public function removePaymentLine(int $index): void
    {
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);
    }

    public function processSale(CreateSaleAction $action): void
    {
        $this->resetErrorBag();
        $session = $this->activeSession;

        if (! $session) {
            $this->addError('pos', 'Se requiere una sesión de caja abierta.');

            return;
        }

        if ($this->cart === []) {
            $this->addError('pos', 'El carrito está vacío.');

            return;
        }

        try {
            $priced = resolve(PriceCartAction::class)->execute($this->cart, $this->appliedCoupon);
            $totals = $priced->totals;
            $currency = $totals->finalTotal->currency;

            $items = array_map(fn ($line) => new SaleItemData(
                variant_id: $line->type === 'variant' ? $line->id : null,
                quantity: $line->quantity,
                unit_price: $line->unitPrice,
                subtotal: $line->lineTotal,
                combo_id: $line->type === 'combo' ? $line->id : null,
            ), $priced->lines);

            $paymentData = [];
            foreach ($this->payments as $payment) {
                $amount = (float) $payment['amount'];

                if (! in_array($payment['method'], self::PAYMENT_METHODS, true) || $amount < 0) {
                    throw ValidationException::withMessages(['pos' => 'Hay un método de pago no válido.']);
                }

                if ($amount > 0) {
                    $paymentData[] = new SalePaymentData($payment['method'], Money::fromFloat($amount, $currency));
                }
            }

            $receipt = $this->receiptData();

            DB::transaction(function () use ($action, $session, $totals, $items, $paymentData, $receipt) {
                $sale = $action->execute(new SaleData(
                    branch_id: $session->cashRegister->branch_id,
                    cash_register_session_id: $session->id,
                    user_id: (int) auth()->id(),
                    customer_id: null,
                    subtotal: $totals->netSubtotal ?? $totals->baseSubtotal,
                    discount: $totals->totalDiscount,
                    tax_amount: $totals->taxAmount,
                    total: $totals->finalTotal,
                    payment_condition: 'contado',
                    items: $items,
                    payments: $paymentData,
                    idempotency_key: $this->checkoutKey,
                    receipt_type: $receipt['type'],
                    customer_doc_type: $receipt['doc_type'],
                    customer_doc_number: $receipt['doc_number'],
                    customer_name: $receipt['name'],
                    customer_address: $receipt['address'],
                ));

                $this->registerCouponUsage($sale->id);
            });

            $this->resetCheckout();
            session()->flash('success', 'Venta registrada.');
        } catch (ValidationException $e) {
            // Los datos del cliente se corrigen en la misma hoja de cobro.
            $key = array_key_exists('customer', $e->errors()) ? 'customer' : 'pos';
            $this->addError($key, collect($e->errors())->flatten()->first());
        }
    }

    public function render()
    {
        return view('livewire.sales.pos-terminal');
    }

    /** Aplica un carrito nuevo solo si el servidor puede ponerle precio. */
    private function tryReplaceCart(array $next): void
    {
        try {
            resolve(PriceCartAction::class)->execute($next, $this->appliedCoupon);
            $this->cart = $next;
        } catch (ValidationException $e) {
            $this->addError('pos', collect($e->errors())->flatten()->first());
        }

        $this->refreshPrices();
    }

    private function refreshPrices(): void
    {
        unset($this->priced);
    }

    private function registerCouponUsage(int $saleId): void
    {
        if (! $this->appliedCoupon) {
            return;
        }

        $coupon = Coupon::where('code', $this->appliedCoupon)->first();

        if ($coupon) {
            DB::table('coupon_usages')->insert([
                'coupon_id' => $coupon->id,
                'sale_id' => $saleId,
                'user_id' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Comprobante y comprador de la venta. Fiscal vuelve a validar al numerar; aquí se
     * revisa antes para no tocar caja ni stock con un documento mal escrito.
     *
     * @return array{type: ?string, doc_type: ?string, doc_number: ?string, name: ?string, address: ?string}
     *
     * @throws ValidationException
     */
    private function receiptData(): array
    {
        $type = $this->fiscalEnabled && $this->receiptType !== '' ? $this->receiptType : null;

        if ($type === null && $this->receiptRequired()) {
            $type = FiscalSaleData::RECEIPT_BOLETA;
        }

        if ($type === null) {
            return ['type' => null, 'doc_type' => null, 'doc_number' => null, 'name' => null, 'address' => null];
        }

        $docType = $type === FiscalSaleData::RECEIPT_FACTURA ? CustomerDocument::RUC : $this->customerDocType;

        try {
            $document = $docType === CustomerDocument::NONE && trim($this->customerDocNumber) === ''
                ? CustomerDocument::none()
                : CustomerDocument::of($docType === CustomerDocument::NONE ? CustomerDocument::DNI : $docType, $this->customerDocNumber);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['customer' => $e->getMessage()]);
        }

        return [
            'type' => $type,
            'doc_type' => $document->type,
            'doc_number' => $document->number,
            'name' => $document->isIdentified() ? mb_substr(trim($this->customerName), 0, 255) : null,
            'address' => $type === FiscalSaleData::RECEIPT_FACTURA ? (mb_substr(trim($this->customerAddress), 0, 255) ?: null) : null,
        ];
    }

    private function resetCheckout(): void
    {
        $this->reset('receiptType', 'customerDocType', 'customerDocNumber', 'customerName', 'customerAddress');
        $this->cart = [];
        $this->payments = [['method' => 'efectivo', 'amount' => 0]];
        $this->couponCode = null;
        $this->appliedCoupon = null;
        $this->showPaymentModal = false;
        $this->checkoutKey = (string) Str::uuid();
        $this->refreshPrices();
    }
}
