<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Sales\Application\Actions\CreateSaleAction;
use App\Modules\Sales\Application\DTOs\SaleData;
use App\Modules\Sales\Application\DTOs\SaleItemData;
use App\Modules\Sales\Application\DTOs\SalePaymentData;
use App\Modules\Sales\Domain\Models\CashRegisterSession;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class PosTerminal extends Component
{
    public $activeSession = null;
    
    // Cart state
    public array $cart = []; // ['variant_id' => [item details]]
    public float $subtotal = 0;
    public float $discount = 0;
    public float $taxRate = 0.18; // Defaulting to an example tax
    public float $taxAmount = 0;
    public float $total = 0;

    // Payment state
    public array $payments = []; // ['method' => 'efectivo', 'amount' => x]
    public bool $showPaymentModal = false;

    // Search state
    public string $searchQuery = '';
    
    public function mount(): void
    {
        if (!auth()->user()?->hasPermissionTo('sales.pos.view')) {
            abort(403);
        }

        $this->activeSession = CashRegisterSession::with('cashRegister.branch')
            ->where('user_id', auth()->id())
            ->whereNull('closed_at')
            ->first();
            
        $this->addPaymentLine('efectivo');
    }

    public function getCatalogProperty(): Collection
    {
        $variants = Variant::with('product')
            ->when(trim($this->searchQuery) !== '', function ($query) {
                $query->whereHas('product', function ($q) {
                    $q->where('name', 'like', '%' . $this->searchQuery . '%');
                })->orWhere('sku', 'like', '%' . $this->searchQuery . '%');
            })
            ->take(15)->get();

        $combos = \App\Modules\Promotions\Domain\Models\Combo::where('is_active', true)
            ->when(trim($this->searchQuery) !== '', function ($query) {
                $query->where('name', 'like', '%' . $this->searchQuery . '%')
                      ->orWhere('sku', 'like', '%' . $this->searchQuery . '%');
            })
            ->take(5)->get();

        // Standardize returning structure mentally: 
        // using object mapping or just returning both and handling in UI.
        return $variants->concat($combos);
    }

    public function addToCart(int $id, string $name, float $price, string $type = 'variant'): void
    {
        $key = "{$type}_{$id}";
        
        if (isset($this->cart[$key])) {
            $this->cart[$key]['quantity']++;
            $this->cart[$key]['subtotal'] = $this->cart[$key]['quantity'] * $this->cart[$key]['unit_price'];
        } else {
            $this->cart[$key] = [
                'type' => $type,
                'variant_id' => $type === 'variant' ? $id : null,
                'combo_id' => $type === 'combo' ? $id : null,
                'name' => $name,
                'quantity' => 1,
                'unit_price' => $price,
                'subtotal' => $price,
            ];
        }
        $this->calculateTotals();
    }

    public function removeFromCart(string $key): void
    {
        unset($this->cart[$key]);
        $this->calculateTotals();
    }

    public ?string $couponCode = null;
    public ?string $appliedCoupon = null;

    public function applyCoupon(): void
    {
        $this->calculateTotals();
    }
    
    public function removeCoupon(): void
    {
        $this->couponCode = null;
        $this->appliedCoupon = null;
        $this->calculateTotals();
    }

    public function calculateTotals(): void
    {
        $items = [];
        foreach ($this->cart as $item) {
            $items[] = new \App\Modules\Sales\Application\DTOs\CartItemToCalculate(
                variantId: $item['variant_id'] ?? null,
                comboId: $item['combo_id'] ?? null,
                quantity: (float)$item['quantity'],
                unitPrice: (float)$item['unit_price']
            );
        }

        $engine = app(\App\Modules\Sales\Application\Actions\CalculateCartTotalsAction::class);
        $request = new \App\Modules\Sales\Application\DTOs\CartCalculationRequest($items, $this->couponCode);
        
        try {
            $result = $engine->execute($request, $this->taxRate);
            
            $this->subtotal = $result->baseSubtotal;
            $this->discount = $result->totalDiscount;
            $this->taxAmount = $result->taxAmount;
            $this->total = $result->finalTotal;
            $this->appliedCoupon = $result->appliedCoupon;
            
            // Sync internal cart item subtotals for visuals
            foreach ($this->cart as $key => &$cItem) {
                $cItem['subtotal'] = $cItem['quantity'] * $cItem['unit_price'];
            }
            
            // Auto-fill payment line
            if (count($this->payments) === 1) {
                $this->payments[0]['amount'] = $this->total;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->couponCode = null; // invalid coupon removed
            $this->addError('coupon', $e->getMessage());
            $this->calculateTotals(); // recalculate without coupon
        }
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

    public function processSale(CreateSaleAction $action)
    {
        if (!$this->activeSession) {
            $this->addError('pos', 'Se requiere una sesión de caja abierta.');
            return;
        }

        if (empty($this->cart)) {
            $this->addError('pos', 'El carrito está vacío.');
            return;
        }

        $items = [];
        foreach ($this->cart as $key => $item) {
            $items[] = new SaleItemData(
                variant_id: $item['variant_id'],
                quantity: (float)$item['quantity'],
                unit_price: (float)$item['unit_price'],
                subtotal: (float)$item['subtotal'],
                combo_id: $item['combo_id']
            );
        }

        $paymentData = [];
        foreach ($this->payments as $payment) {
            if ((float)$payment['amount'] > 0) {
                $paymentData[] = new SalePaymentData(
                    payment_method: $payment['method'],
                    amount: (float)$payment['amount']
                );
            }
        }

        try {
            $sale = $action->execute(new SaleData(
                branch_id: $this->activeSession->cashRegister->branch_id,
                cash_register_session_id: $this->activeSession->id,
                user_id: auth()->id(),
                customer_id: null, // could come from UI
                subtotal: $this->subtotal,
                discount: $this->discount,
                tax_amount: $this->taxAmount,
                total: $this->total,
                payment_condition: 'contado',
                items: $items,
                payments: $paymentData
            ));

            if ($this->appliedCoupon) {
                // Register coupon usage
                $coupon = \App\Modules\Promotions\Domain\Models\Coupon::where('code', $this->appliedCoupon)->first();
                if ($coupon) {
                    \Illuminate\Support\Facades\DB::table('coupon_usages')->insert([
                        'coupon_id' => $coupon->id,
                        'sale_id' => $sale->id,
                        'user_id' => auth()->id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $this->cart = [];
            $this->payments = [];
            $this->addPaymentLine('efectivo');
            $this->couponCode = null;
            $this->appliedCoupon = null;
            $this->calculateTotals();
            $this->showPaymentModal = false;

            session()->flash('success', 'Venta Registrada Exitosamente.');
        } catch (\Exception $e) {
             session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.sales.pos-terminal', [
            // Return empty if no register open to show fallback view
        ]);
    }
}
