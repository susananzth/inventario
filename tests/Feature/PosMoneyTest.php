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
use App\Modules\Promotions\Domain\Models\Coupon;
use App\Modules\Promotions\Domain\Models\Promotion;
use App\Modules\Sales\Application\Actions\CreateSaleAction;
use App\Modules\Sales\Application\Actions\OpenRegisterAction;
use App\Modules\Sales\Application\Actions\PriceCartAction;
use App\Modules\Sales\Application\Actions\ProcessSaleReturnAction;
use App\Modules\Sales\Application\DTOs\SaleData;
use App\Modules\Sales\Application\DTOs\SaleItemData;
use App\Modules\Sales\Application\DTOs\SalePaymentData;
use App\Modules\Sales\Application\DTOs\SaleReturnData;
use App\Modules\Sales\Application\DTOs\SaleReturnItemData;
use App\Modules\Sales\Domain\Models\CashRegister;
use App\Modules\Sales\Domain\Models\Sale;
use App\Modules\Sales\Infrastructure\Http\Livewire\PosTerminal;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);

    $this->company = Company::query()->first() ?? Company::create(['name' => 'Demo', 'base_currency' => 'PEN']);
    $this->company->update([
        'base_currency' => 'PEN',
        'tax_rate' => 0.18,
        'prices_include_tax' => true,
        'allow_negative_stock' => true,
    ]);

    // El seeder de demostración trae promociones y cupones activos; aquí se mide el precio puro.
    Promotion::query()->delete();
    Coupon::query()->delete();

    $this->branch = Branch::query()->first();
    // Cajero propio con el rol de administrador, sin turnos abiertos por el seeder.
    $this->admin = User::factory()->create([
        'role_id' => User::where('email', 'admin@invexpyme.com')->value('role_id'),
    ]);

    $product = Product::create([
        'name' => 'Arroz 1kg',
        'category_id' => Category::create(['name' => 'Abarrotes'])->id,
        'base_unit_id' => Unit::create(['name' => 'Unidad', 'short_name' => 'und'])->id,
    ]);
    $this->variant = Variant::create([
        'product_id' => $product->id,
        'sku' => 'ARROZ-1',
        'qr_code' => 'QR-ARROZ-1',
        'price' => Money::fromFloat(10.00, 'PEN'),
    ]);

    $this->stockIn = fn (float $qty) => resolve(RegisterMovementAction::class)->execute(new MovementData(
        branch_id: $this->branch->id, variant_id: $this->variant->id, batch_id: null,
        user_id: $this->admin->id, type: 'in', quantity: $qty, cost: Money::fromFloat(5, 'PEN'),
        status: 'disponible', reason: 'Stock inicial',
    ));
    $this->stock = fn () => resolve(GetStockAction::class)->execute($this->branch->id, $this->variant->id);

    $register = CashRegister::create(['branch_id' => $this->branch->id, 'name' => 'Caja 1']);
    $this->session = resolve(OpenRegisterAction::class)->execute($register, $this->admin->id, 0);
});

function priceOne(int $variantId, float $quantity)
{
    return resolve(PriceCartAction::class)->execute([
        'v' => ['type' => 'variant', 'id' => $variantId, 'quantity' => $quantity],
    ]);
}

test('the server ignores any price or total the browser sends', function () {
    $priced = resolve(PriceCartAction::class)->execute([
        'v' => ['type' => 'variant', 'id' => $this->variant->id, 'quantity' => 3, 'unit_price' => 0.01, 'total' => 0.01],
    ]);

    expect($priced->totals->finalTotal->toFloat())->toBe(30.0)
        ->and($priced->lines[0]->unitPrice->toFloat())->toBe(10.0);
});

test('tax is separated from the price with correct rounding', function (float $rate, bool $inclusive, float $price, float $qty, float $net, float $tax, float $total) {
    $this->company->update(['tax_rate' => $rate, 'prices_include_tax' => $inclusive]);
    $this->variant->update(['price' => Money::fromFloat($price, 'PEN')]);

    $totals = priceOne($this->variant->id, $qty)->totals;

    expect($totals->netSubtotal->toFloat())->toBe($net)
        ->and($totals->taxAmount->toFloat())->toBe($tax)
        ->and($totals->finalTotal->toFloat())->toBe($total)
        ->and($totals->netSubtotal->amount + $totals->taxAmount->amount)->toBe($totals->finalTotal->amount);
})->with([
    'IGV 18% incluido, S/ 3.50' => [0.18, true, 3.50, 1, 2.97, 0.53, 3.50],
    'IVA 16% incluido, 100.00' => [0.16, true, 100.00, 1, 86.21, 13.79, 100.00],
    'IGV 18% no incluido, 100.00' => [0.18, false, 100.00, 1, 100.00, 18.00, 118.00],
    'sin impuesto, 2 x 5.25' => [0.0, true, 5.25, 2, 10.50, 0.0, 10.50],
    'cantidad fraccionaria (0.5 kg a 7.00)' => [0.18, true, 7.00, 0.5, 2.97, 0.53, 3.50],
]);

test('a product without a price cannot be sold', function () {
    $this->variant->update(['price' => Money::fromFloat(0, 'PEN')]);

    expect(fn () => priceOne($this->variant->id, 1))->toThrow(ValidationException::class);
});

test('invalid cart entries are rejected', function (array $entry) {
    expect(fn () => resolve(PriceCartAction::class)->execute(['x' => $entry]))->toThrow(ValidationException::class);
})->with([
    'cantidad negativa' => [['type' => 'variant', 'id' => 1, 'quantity' => -2]],
    'cantidad cero' => [['type' => 'variant', 'id' => 1, 'quantity' => 0]],
    'tipo desconocido' => [['type' => 'hack', 'id' => 1, 'quantity' => 1]],
    'producto inexistente' => [['type' => 'variant', 'id' => 999999, 'quantity' => 1]],
]);

test('the pos charges the server price and discounts stock', function () {
    ($this->stockIn)(10);

    Livewire::actingAs($this->admin)->test(PosTerminal::class)
        ->call('addToCart', 'variant', $this->variant->id)
        ->call('incrementQuantity', "variant_{$this->variant->id}")
        ->call('openPayment')
        ->call('processSale')
        ->assertHasNoErrors();

    $sale = Sale::latest('id')->first();

    expect($sale->total->toFloat())->toBe(20.0)
        ->and($sale->subtotal->toFloat() + $sale->tax_amount->toFloat())->toBe(20.0)
        ->and(($this->stock)())->toBe(8.0);
});

test('tampering with the cart quantity cannot produce a negative charge', function () {
    ($this->stockIn)(10);

    $component = Livewire::actingAs($this->admin)->test(PosTerminal::class)
        ->call('addToCart', 'variant', $this->variant->id)
        ->set("cart.variant_{$this->variant->id}.quantity", -5)
        ->call('openPayment');

    $before = Sale::count();
    $component->call('processSale')->assertHasErrors('pos');

    expect(Sale::count())->toBe($before);
});

test('the browser cannot change the cash session or the checkout key', function (string $property, mixed $value) {
    Livewire::actingAs($this->admin)->test(PosTerminal::class)->set($property, $value);
})->with([
    'turno de caja' => ['sessionId', 999],
    'clave de cobro' => ['checkoutKey', 'otra'],
])->throws(Exception::class, 'Cannot update locked property');

test('a product without a price cannot even enter the cart', function () {
    $this->variant->update(['price' => Money::fromFloat(0, 'PEN')]);

    Livewire::actingAs($this->admin)->test(PosTerminal::class)
        ->call('addToCart', 'variant', $this->variant->id)
        ->assertHasErrors('pos')
        ->assertSet('cart', []);
});

function saleData(object $test, string $key, float $total = 10.0, float $tax = 1.53): SaleData
{
    return new SaleData(
        branch_id: $test->branch->id,
        cash_register_session_id: $test->session->id,
        user_id: $test->admin->id,
        customer_id: null,
        subtotal: Money::fromFloat($total - $tax, 'PEN'),
        discount: Money::fromFloat(0, 'PEN'),
        tax_amount: Money::fromFloat($tax, 'PEN'),
        total: Money::fromFloat($total, 'PEN'),
        payment_condition: 'contado',
        items: [new SaleItemData($test->variant->id, 1, Money::fromFloat(10, 'PEN'), Money::fromFloat(10, 'PEN'))],
        payments: [new SalePaymentData('efectivo', Money::fromFloat($total, 'PEN'))],
        idempotency_key: $key,
    );
}

test('sending the same checkout twice creates a single sale', function () {
    ($this->stockIn)(10);
    $action = resolve(CreateSaleAction::class);
    $before = Sale::count();

    $first = $action->execute(saleData($this, 'clave-1'));
    $second = $action->execute(saleData($this, 'clave-1'));

    expect($second->id)->toBe($first->id)
        ->and(Sale::count())->toBe($before + 1)
        ->and(($this->stock)())->toBe(9.0);
});

test('a sale whose amounts do not add up is rejected', function () {
    $data = new SaleData(
        branch_id: $this->branch->id, cash_register_session_id: $this->session->id, user_id: $this->admin->id,
        customer_id: null,
        subtotal: Money::fromFloat(1, 'PEN'), discount: Money::fromFloat(0, 'PEN'),
        tax_amount: Money::fromFloat(0, 'PEN'), total: Money::fromFloat(10, 'PEN'),
        payment_condition: 'contado',
        items: [new SaleItemData($this->variant->id, 1, Money::fromFloat(10, 'PEN'), Money::fromFloat(10, 'PEN'))],
        payments: [new SalePaymentData('efectivo', Money::fromFloat(10, 'PEN'))],
    );

    expect(fn () => resolve(CreateSaleAction::class)->execute($data))->toThrow(ValidationException::class);
});

test('a line whose subtotal does not match its price is rejected', function () {
    $data = new SaleData(
        branch_id: $this->branch->id, cash_register_session_id: $this->session->id, user_id: $this->admin->id,
        customer_id: null,
        subtotal: Money::fromFloat(1, 'PEN'), discount: Money::fromFloat(0, 'PEN'),
        tax_amount: Money::fromFloat(0, 'PEN'), total: Money::fromFloat(1, 'PEN'),
        payment_condition: 'contado',
        items: [new SaleItemData($this->variant->id, 1, Money::fromFloat(10, 'PEN'), Money::fromFloat(1, 'PEN'))],
        payments: [new SalePaymentData('efectivo', Money::fromFloat(1, 'PEN'))],
    );

    expect(fn () => resolve(CreateSaleAction::class)->execute($data))->toThrow(ValidationException::class);
});

test('selling without stock follows the company policy', function () {
    $action = resolve(CreateSaleAction::class);

    $this->company->update(['allow_negative_stock' => true]);
    $action->execute(saleData($this, 'permitida'));
    expect(($this->stock)())->toBe(-1.0);

    $this->company->update(['allow_negative_stock' => false]);
    $before = Sale::count();

    expect(fn () => $action->execute(saleData($this, 'bloqueada')))->toThrow(ValidationException::class)
        ->and(Sale::count())->toBe($before)
        ->and(($this->stock)())->toBe(-1.0);
});

test('manual stock adjustments can never leave stock negative', function () {
    $this->company->update(['allow_negative_stock' => true]);

    expect(fn () => resolve(RegisterMovementAction::class)->execute(new MovementData(
        branch_id: $this->branch->id, variant_id: $this->variant->id, batch_id: null,
        user_id: $this->admin->id, type: 'out', quantity: 1, cost: null,
        status: 'disponible', reason: 'Merma',
    )))->toThrow(ValidationException::class);
});

/** Venta de 2 unidades por el POS y devolución de una a la vez. */
function sellTwoAndReturn(object $test): array
{
    Livewire::actingAs($test->admin)->test(PosTerminal::class)
        ->call('addToCart', 'variant', $test->variant->id)
        ->call('incrementQuantity', "variant_{$test->variant->id}")
        ->call('openPayment')
        ->call('processSale')
        ->assertHasNoErrors();

    $sale = Sale::latest('id')->first();
    $return = fn () => resolve(ProcessSaleReturnAction::class)->execute(
        new SaleReturnData($sale->id, $test->admin->id, 'Cambio', [
            new SaleReturnItemData($sale->items()->value('id'), 1, 'disponible'),
        ]),
    );

    return [$sale, $return()->total_refunded->amount, $return()->total_refunded->amount];
}

test('una devolución reembolsa lo pagado, con el descuento de la venta', function () {
    ($this->stockIn)(10);
    Promotion::create([
        'name' => '10 % todo', 'discount_type' => 'percent', 'discount_percentage' => 10,
        'start_date' => now()->subDay(), 'end_date' => now()->addDay(), 'is_stackable' => false, 'is_active' => true, 'conditions' => [],
    ]);

    [$sale, $first, $second] = sellTwoAndReturn($this);

    expect($sale->total->amount)->toBe(1800)
        ->and($first)->toBe(900)
        ->and($second)->toBe(900);
});

test('con precios sin impuesto la devolución también reembolsa el impuesto cobrado', function () {
    ($this->stockIn)(10);
    $this->company->update(['prices_include_tax' => false]);

    [$sale, $first, $second] = sellTwoAndReturn($this);

    expect($sale->total->amount)->toBe(2360)
        ->and($first + $second)->toBe(2360)
        ->and($first)->toBe(1180);
});
