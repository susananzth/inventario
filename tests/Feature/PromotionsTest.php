<?php

use App\Modules\Promotions\Domain\Models\Combo;
use App\Modules\Promotions\Domain\Models\ComboItem;
use App\Modules\Promotions\Domain\Models\Coupon;
use App\Modules\Promotions\Domain\Models\Promotion;
use App\Modules\Sales\Application\Actions\CalculateCartTotalsAction;
use App\Modules\Sales\Application\DTOs\CartCalculationRequest;
use App\Modules\Sales\Application\DTOs\CartItemToCalculate;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('pricing engine calculates base price correctly without promotions', function () {
    $action = app(CalculateCartTotalsAction::class);
    
    $request = new CartCalculationRequest([
        new CartItemToCalculate(1, null, 2, \App\Shared\Domain\ValueObjects\Money::fromFloat(50.00)), // 100
        new CartItemToCalculate(null, 1, 1, \App\Shared\Domain\ValueObjects\Money::fromFloat(150.00)), // 150
    ]);
    
    $result = $action->execute($request, 0.10);
    
    expect($result->baseSubtotal->toFloat())->toBe(250.0)
          ->and($result->totalDiscount->toFloat())->toBe(0.0)
          ->and($result->finalTotal->toFloat())->toBe(275.0); // 250 + 10%
});

test('pricing engine applies best non-stackable promotion replacing smaller stackables', function () {
    // Promo 1: Stackable $10
    Promotion::create([
        'name' => 'Stackable 10', 'discount_type' => 'fixed', 'discount_amount' => \App\Shared\Domain\ValueObjects\Money::fromFloat(10),
        'start_date' => now()->subDay(), 'end_date' => now()->addDay(),
        'is_stackable' => true, 'is_active' => true
    ]);
    
    // Promo 2: Stackable 5%
    Promotion::create([
        'name' => 'Stackable 5%', 'discount_type' => 'percent', 'discount_percentage' => 5,
        'start_date' => now()->subDay(), 'end_date' => now()->addDay(),
        'is_stackable' => true, 'is_active' => true
    ]);
    
    // Promo 3: Non-stackable 20% (Best)
    Promotion::create([
        'name' => 'Black Friday 20%', 'discount_type' => 'percent', 'discount_percentage' => 20,
        'start_date' => now()->subDay(), 'end_date' => now()->addDay(),
        'is_stackable' => false, 'is_active' => true
    ]);

    $action = app(CalculateCartTotalsAction::class);
    // Base = 100
    $request = new CartCalculationRequest([
        new CartItemToCalculate(1, null, 1, \App\Shared\Domain\ValueObjects\Money::fromFloat(100.0))
    ]);
    
    $result = $action->execute($request);
    
    // Stackables sum: 10 + 5 = 15.
    // Non-stackable: 20
    // Best is 20.
    expect($result->discountAuto->toFloat())->toBe(20.0)
          ->and($result->finalTotal->toFloat())->toBe(80.0);
});

test('pricing engine calculates stackables sum if it beats non-stackable', function () {
    // Promo 1: Stackable $20
    Promotion::create([
        'name' => 'Stackable 20', 'discount_type' => 'fixed', 'discount_amount' => \App\Shared\Domain\ValueObjects\Money::fromFloat(20),
        'start_date' => now()->subDay(), 'end_date' => now()->addDay(),
        'is_stackable' => true, 'is_active' => true
    ]);
    
    // Promo 2: Non-stackable $10 
    Promotion::create([
        'name' => 'Weak Nonstackable', 'discount_type' => 'fixed', 'discount_amount' => \App\Shared\Domain\ValueObjects\Money::fromFloat(10),
        'start_date' => now()->subDay(), 'end_date' => now()->addDay(),
        'is_stackable' => false, 'is_active' => true
    ]);

    $action = app(CalculateCartTotalsAction::class);
    // Base = 100
    $request = new CartCalculationRequest([
        new CartItemToCalculate(1, null, 1, \App\Shared\Domain\ValueObjects\Money::fromFloat(100.0))
    ]);
    
    $result = $action->execute($request);
    
    // Best is stackables (20) vs Nonstackable (10)
    expect($result->discountAuto->toFloat())->toBe(20.0)
          ->and($result->finalTotal->toFloat())->toBe(80.0);
});

test('pricing engine applies manual coupon AFTER auto promotions', function () {
    // Promo Auto: -20%
    Promotion::create([
        'name' => 'Auto', 'discount_type' => 'percent', 'discount_percentage' => 20,
        'start_date' => now()->subDay(), 'end_date' => now()->addDay(),
        'is_stackable' => false, 'is_active' => true
    ]);
    
    // Coupon: -$10
    Coupon::create([
        'code' => 'MINUS10', 'discount_type' => 'fixed', 'discount_amount' => \App\Shared\Domain\ValueObjects\Money::fromFloat(10),
        'is_active' => true
    ]);
    
    $action = app(CalculateCartTotalsAction::class);
    // Base = 100. 100 - 20% = 80. Then 80 - 10 = 70.
    $request = new CartCalculationRequest([
        new CartItemToCalculate(1, null, 1, \App\Shared\Domain\ValueObjects\Money::fromFloat(100.0))
    ], 'MINUS10');
    
    $result = $action->execute($request);
    
    expect($result->baseSubtotal->toFloat())->toBe(100.0)
          ->and($result->discountAuto->toFloat())->toBe(20.0)
          ->and($result->discountCoupon->toFloat())->toBe(10.0)
          ->and($result->finalTotal->toFloat())->toBe(70.0);
});

test('combo sale subtracts underlying variants via listener', function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);

    $company = \App\Modules\Company\Domain\Models\Company::create(['name' => 'Demo', 'base_currency' => 'USD']);
    $branch = \App\Modules\Company\Domain\Models\Branch::create(['company_id' => $company->id, 'name' => 'Main', 'is_active' => true]);
    $user = \App\Modules\Identity\Domain\Models\User::factory()->create();
    
    $unit = \App\Modules\Catalog\Domain\Models\Unit::create(['name' => 'PZ', 'short_name' => 'pz']);
    $cat = \App\Modules\Catalog\Domain\Models\Category::create(['name' => 'Cat']);
    $prod1 = \App\Modules\Catalog\Domain\Models\Product::create(['name' => 'P1', 'category_id' => $cat->id, 'base_unit_id' => $unit->id]);
    $prod2 = \App\Modules\Catalog\Domain\Models\Product::create(['name' => 'P2', 'category_id' => $cat->id, 'base_unit_id' => $unit->id]);
    
    $var1 = \App\Modules\Catalog\Domain\Models\Variant::create(['product_id' => $prod1->id, 'sku' => 'V1', 'qr_code' => 'QR1']);
    $var2 = \App\Modules\Catalog\Domain\Models\Variant::create(['product_id' => $prod2->id, 'sku' => 'V2', 'qr_code' => 'QR2']);

    app(\App\Modules\Inventory\Application\Actions\RegisterMovementAction::class)->execute(
        new \App\Modules\Inventory\Application\DTOs\MovementData($branch->id, $var1->id, null, $user->id, 'in', 10, \App\Shared\Domain\ValueObjects\Money::fromFloat(0), 'disponible', 'Init')
    );
    app(\App\Modules\Inventory\Application\Actions\RegisterMovementAction::class)->execute(
        new \App\Modules\Inventory\Application\DTOs\MovementData($branch->id, $var2->id, null, $user->id, 'in', 10, \App\Shared\Domain\ValueObjects\Money::fromFloat(0), 'disponible', 'Init')
    );

    // Create Combo
    $combo = Combo::create(['name' => 'Combo 1', 'sku' => 'C1', 'price' => \App\Shared\Domain\ValueObjects\Money::fromFloat(50.0)]);
    ComboItem::create(['combo_id' => $combo->id, 'variant_id' => $var1->id, 'quantity' => 2]);
    ComboItem::create(['combo_id' => $combo->id, 'variant_id' => $var2->id, 'quantity' => 1]);

    $register = \App\Modules\Sales\Domain\Models\CashRegister::create(['branch_id' => $branch->id, 'name' => 'Caja 1']);
    $session = app(\App\Modules\Sales\Application\Actions\OpenRegisterAction::class)->execute($register, $user->id, 100);

    // Buy 2 Combos
    app(\App\Modules\Sales\Application\Actions\CreateSaleAction::class)->execute(new \App\Modules\Sales\Application\DTOs\SaleData(
        branch_id: $branch->id,
        cash_register_session_id: $session->id,
        user_id: $user->id,
        customer_id: null,
        subtotal: \App\Shared\Domain\ValueObjects\Money::fromFloat(100), discount: \App\Shared\Domain\ValueObjects\Money::fromFloat(0), tax_amount: \App\Shared\Domain\ValueObjects\Money::fromFloat(0), total: \App\Shared\Domain\ValueObjects\Money::fromFloat(100),
        payment_condition: 'contado',
        items: [
            new \App\Modules\Sales\Application\DTOs\SaleItemData(null, 2, \App\Shared\Domain\ValueObjects\Money::fromFloat(50), \App\Shared\Domain\ValueObjects\Money::fromFloat(100), $combo->id)
        ],
        payments: [
            new \App\Modules\Sales\Application\DTOs\SalePaymentData('efectivo', \App\Shared\Domain\ValueObjects\Money::fromFloat(100))
        ]
    ));

    $getStock = app(\App\Modules\Inventory\Application\Actions\GetStockAction::class);
    
    // Var1: started \App\Shared\Domain\ValueObjects\Money::fromFloat(10), bought 2 combos * 2 = 4 -> 6 remaining
    expect((float)$getStock->execute($branch->id, $var1->id, null, 'disponible'))->toBe(6.0);
    
    // Var2: started \App\Shared\Domain\ValueObjects\Money::fromFloat(10), bought 2 combos * 1 = 2 -> 8 remaining
    expect((float)$getStock->execute($branch->id, $var2->id, null, 'disponible'))->toBe(8.0);
});
