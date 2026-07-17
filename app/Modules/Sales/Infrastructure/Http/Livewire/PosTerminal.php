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
        $query = Variant::with('product');
        if (trim($this->searchQuery) !== '') {
            $query->whereHas('product', function ($q) {
                $q->where('name', 'like', '%' . $this->searchQuery . '%');
            })->orWhere('sku', 'like', '%' . $this->searchQuery . '%');
        }
        return $query->take(20)->get();
    }

    public function addToCart(int $variantId, string $name, float $price): void
    {
        if (isset($this->cart[$variantId])) {
            $this->cart[$variantId]['quantity']++;
            $this->cart[$variantId]['subtotal'] = $this->cart[$variantId]['quantity'] * $this->cart[$variantId]['unit_price'];
        } else {
            $this->cart[$variantId] = [
                'name' => $name,
                'quantity' => 1,
                'unit_price' => $price,
                'subtotal' => $price,
            ];
        }
        $this->calculateTotals();
    }

    public function removeFromCart(int $variantId): void
    {
        unset($this->cart[$variantId]);
        $this->calculateTotals();
    }

    public function calculateTotals(): void
    {
        $this->subtotal = collect($this->cart)->sum('subtotal');
        // Simple logic for tax embedded or separate - we'll do tax inclusive for POS standard simple model, or exclusive.
        // Let's do simple sum mapping.
        $taxable = $this->subtotal - $this->discount;
        $this->taxAmount = $taxable * $this->taxRate;
        $this->total = $taxable + $this->taxAmount;
        
        // Auto-fill active payment line to total if it's the only one
        if (count($this->payments) === 1) {
            $this->payments[0]['amount'] = $this->total;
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

        $items = [];
        foreach ($this->cart as $variantId => $item) {
            $items[] = new SaleItemData(
                variant_id: $variantId,
                quantity: (float)$item['quantity'],
                unit_price: (float)$item['unit_price'],
                subtotal: (float)$item['subtotal']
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
            $action->execute(new SaleData(
                branch_id: $this->activeSession->cashRegister->branch_id,
                cash_register_session_id: $this->activeSession->id,
                user_id: auth()->id(),
                customer_id: null,
                subtotal: $this->subtotal,
                discount: $this->discount,
                tax_amount: $this->taxAmount,
                total: $this->total,
                payment_condition: 'contado',
                items: $items,
                payments: $paymentData
            ));

            $this->cart = [];
            $this->payments = [];
            $this->addPaymentLine('efectivo');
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
