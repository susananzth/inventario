<?php

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Company\Domain\Models\Company;
use App\Modules\Identity\Domain\Models\User;
use App\Modules\Inventory\Application\Actions\GetStockAction;
use App\Modules\Inventory\Application\Actions\ReclassifyStockAction;
use App\Modules\Inventory\Application\Actions\RegisterMovementAction;
use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Modules\Sales\Application\Actions\CreateSaleAction;
use App\Modules\Sales\Application\Actions\OpenRegisterAction;
use App\Modules\Sales\Application\Actions\ProcessSaleReturnAction;
use App\Modules\Sales\Application\Actions\RegisterAccountPaymentAction;
use App\Modules\Sales\Application\DTOs\SaleData;
use App\Modules\Sales\Application\DTOs\SaleItemData;
use App\Modules\Sales\Application\DTOs\SalePaymentData;
use App\Modules\Sales\Application\DTOs\SaleReturnData;
use App\Modules\Sales\Application\DTOs\SaleReturnItemData;
use App\Modules\Sales\Domain\Models\AccountsReceivable;
use App\Modules\Sales\Domain\Models\CashRegister;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);

    Company::create(['name' => 'Demo', 'base_currency' => 'USD']);
    $this->branch = Branch::create(['company_id' => 1, 'name' => 'Main', 'is_active' => true]);
    $this->user = User::factory()->create();
    
    $unit = Unit::create(['name' => 'PZ', 'short_name' => 'pz']);
    $cat = Category::create(['name' => 'Cat']);
    $prod = Product::create(['name' => 'Prod', 'category_id' => $cat->id, 'base_unit_id' => $unit->id]);
    $this->variant = Variant::create(['product_id' => $prod->id, 'sku' => 'SKUXYZ', 'qr_code' => 'QRXYZ']);
    
    $this->register = CashRegister::create(['branch_id' => $this->branch->id, 'name' => 'Caja 1']);
    
    $stockRegister = app(RegisterMovementAction::class);
    $stockRegister->execute(new MovementData($this->branch->id, $this->variant->id, null, $this->user->id, 'in', 50, \App\Shared\Domain\ValueObjects\Money::fromFloat(10), 'disponible', 'Init'));
    
    $openAction = app(OpenRegisterAction::class);
    $this->session = $openAction->execute($this->register, $this->user->id, 100.00);
});

test('it generates account receivable on credit sale and handles payments correctly', function () {
    $createSaleAction = app(CreateSaleAction::class);
    
    // Credit Sale
    $sale = $createSaleAction->execute(new SaleData(
        branch_id: $this->branch->id,
        cash_register_session_id: $this->session->id,
        user_id: $this->user->id,
        customer_id: 1, // dummy customer
        subtotal: \App\Shared\Domain\ValueObjects\Money::fromFloat(100), discount: \App\Shared\Domain\ValueObjects\Money::fromFloat(0), tax_amount: \App\Shared\Domain\ValueObjects\Money::fromFloat(0), total: \App\Shared\Domain\ValueObjects\Money::fromFloat(100),
        payment_condition: 'credito',
        items: [
            new SaleItemData($this->variant->id, 5, \App\Shared\Domain\ValueObjects\Money::fromFloat(20), \App\Shared\Domain\ValueObjects\Money::fromFloat(100))
        ],
        payments: [
            // Even if Credit, they might give a 0 "initial downpayment" or small partial right now via payments.
            new SalePaymentData('efectivo', \App\Shared\Domain\ValueObjects\Money::fromFloat(0)) // Forcing 0 for purely credit
        ]
    ));

    $account = AccountsReceivable::where('sale_id', $sale->id)->first();
    
    expect($account)->not->toBeNull()
          ->and($account->total_amount->toFloat())->toBe(100.00)
          ->and($account->status)->toBe('pending');
          
    $paymentAction = app(RegisterAccountPaymentAction::class);
    
    // Partially pay
    $paymentAction->execute($account, $this->user->id, \App\Shared\Domain\ValueObjects\Money::fromFloat(40.00), 'efectivo');
    $account->refresh();
    
    expect($account->paid_amount->toFloat())->toBe(40.00)
          ->and($account->status)->toBe('partial');
          
    // Fully pay
    $paymentAction->execute($account, $this->user->id, \App\Shared\Domain\ValueObjects\Money::fromFloat(60.00), 'transferencia');
    $account->refresh();
    
    expect($account->paid_amount->toFloat())->toBe(100.00)
          ->and($account->status)->toBe('paid');
});

test('it handles returns shifting stock to en_evaluacion and later reclassifying it', function () {
    // 1. Sale
    $createSaleAction = app(CreateSaleAction::class);
    $sale = $createSaleAction->execute(new SaleData(
        branch_id: $this->branch->id,
        cash_register_session_id: $this->session->id,
        user_id: $this->user->id,
        customer_id: null,
        subtotal: \App\Shared\Domain\ValueObjects\Money::fromFloat(100), discount: \App\Shared\Domain\ValueObjects\Money::fromFloat(0), tax_amount: \App\Shared\Domain\ValueObjects\Money::fromFloat(0), total: \App\Shared\Domain\ValueObjects\Money::fromFloat(100),
        payment_condition: 'contado',
        items: [
            new SaleItemData($this->variant->id, 5, \App\Shared\Domain\ValueObjects\Money::fromFloat(20), \App\Shared\Domain\ValueObjects\Money::fromFloat(100)) // Bought 5
        ],
        payments: [new SalePaymentData('efectivo', \App\Shared\Domain\ValueObjects\Money::fromFloat(100))]
    ));
    
    $getStock = app(GetStockAction::class);
    expect((float)$getStock->execute($this->branch->id, $this->variant->id, null, 'disponible'))->toBe(45.0); // 50 - 5
    
    // 2. Return 2 items to en_evaluacion
    $returnAction = app(ProcessSaleReturnAction::class);
    $saleItem = $sale->items->first();
    
    $returnAction->execute(new SaleReturnData(
        sale_id: $sale->id,
        user_id: $this->user->id,
        reason: 'Cliente dice que fallan',
        items: [
            new SaleReturnItemData($saleItem->id, 2, 'en_evaluacion')
        ]
    ));
    
    // 3. Verify stock en_evaluacion is 2, disponible is still 45
    expect((float)$getStock->execute($this->branch->id, $this->variant->id, null, 'disponible'))->toBe(45.0)
          ->and((float)$getStock->execute($this->branch->id, $this->variant->id, null, 'en_evaluacion'))->toBe(2.0);
          
    // 4. Reclassify Action (Almacen)
    $reclassifyAction = app(ReclassifyStockAction::class);
    $reclassifyAction->execute($this->branch->id, $this->variant->id, 2.0, 'danado', $this->user->id);
    
    // 5. Verify final stock statuses
    expect((float)$getStock->execute($this->branch->id, $this->variant->id, null, 'en_evaluacion'))->toBe(0.0)
          ->and((float)$getStock->execute($this->branch->id, $this->variant->id, null, 'danado'))->toBe(2.0);
});
