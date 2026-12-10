<?php

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Company\Domain\Models\Company;
use App\Modules\Identity\Domain\Models\User;
use App\Modules\Inventory\Application\Actions\GetStockAction;
use App\Modules\Inventory\Application\Actions\RegisterMovementAction;
use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Modules\Sales\Application\Actions\CloseRegisterAction;
use App\Modules\Sales\Application\Actions\CreateSaleAction;
use App\Modules\Sales\Application\Actions\OpenRegisterAction;
use App\Modules\Sales\Application\DTOs\SaleData;
use App\Modules\Sales\Application\DTOs\SaleItemData;
use App\Modules\Sales\Application\DTOs\SalePaymentData;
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
});

test('it can open and close cash register successfully computing the difference', function () {
    $openAction = app(OpenRegisterAction::class);
    $session = $openAction->execute($this->register, $this->user->id, 100.00);

    expect((float)$session->opening_amount)->toBe(100.00)
          ->and($session->closed_at)->toBeNull();

    // No sales performed. Let's close with 120. Should yield 20 difference.
    $closeAction = app(CloseRegisterAction::class);
    $closedSession = $closeAction->execute($session, 120.00);
    
    expect((float)$closedSession->expected_close_amount)->toBe(100.00)
          ->and((float)$closedSession->difference)->toBe(20.00);
});

test('it creates a sale and correctly decreases inventory by event capturing', function () {
    // 1. Initial stock setup: 15 items
    $stockRegister = app(RegisterMovementAction::class);
    $stockRegister->execute(new MovementData($this->branch->id, $this->variant->id, null, $this->user->id, 'in', 15, \App\Shared\Domain\ValueObjects\Money::fromFloat(5), 'disponible', 'Init'));
    
    $getStock = app(GetStockAction::class);
    expect($getStock->execute($this->branch->id, $this->variant->id))->toBe(15.0);

    // 2. Open session
    $openAction = app(OpenRegisterAction::class);
    $session = $openAction->execute($this->register, $this->user->id, 50.00);

    // 3. Sell 3 items
    $createSaleAction = app(CreateSaleAction::class);
    
    $sale = $createSaleAction->execute(new SaleData(
        branch_id: $this->branch->id,
        cash_register_session_id: $session->id,
        user_id: $this->user->id,
        customer_id: null,
        subtotal: \App\Shared\Domain\ValueObjects\Money::fromFloat(30), 
        discount: \App\Shared\Domain\ValueObjects\Money::fromFloat(0), 
        tax_amount: \App\Shared\Domain\ValueObjects\Money::fromFloat(0), 
        total: \App\Shared\Domain\ValueObjects\Money::fromFloat(30),
        payment_condition: 'contado',
        items: [
            new SaleItemData($this->variant->id, 3, \App\Shared\Domain\ValueObjects\Money::fromFloat(10), \App\Shared\Domain\ValueObjects\Money::fromFloat(30))
        ],
        payments: [
            new SalePaymentData('efectivo', \App\Shared\Domain\ValueObjects\Money::fromFloat(30))
        ]
    ));

    expect((float)$sale->total->toFloat())->toEqual(30.00);

    // 4. Verify the Listener worked: stock should be 12 (15 - 3)
    expect($getStock->execute($this->branch->id, $this->variant->id))->toBe(12.0);

    // 5. Verify physical register cash expectation (50 init + 30 cash = 80)
    $closeAction = app(CloseRegisterAction::class);
    $closedSession = $closeAction->execute($session, 80.00);
    
    expect((float)$closedSession->expected_close_amount)->toBe(80.00)
          ->and((float)$closedSession->difference)->toBe(0.00);
});
