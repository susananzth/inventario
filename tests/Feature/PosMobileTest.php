<?php

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Company\Domain\Models\Company;
use App\Modules\Identity\Domain\Models\User;
use App\Modules\Sales\Domain\Models\CashRegister;
use App\Modules\Sales\Domain\Models\CashRegisterSession;
use App\Modules\Sales\Infrastructure\Http\Livewire\PosTerminal;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);
    $this->company = Company::query()->first();
    $this->company->update(['base_currency' => 'PEN', 'allow_negative_stock' => true]);
    $this->branch = Branch::query()->first();
    $this->cashier = User::factory()->create([
        'role_id' => User::where('email', 'admin@invexpyme.com')->value('role_id'),
    ]);
    $this->cashier->branches()->syncWithoutDetaching([$this->branch->id]);
    CashRegisterSession::query()->update(['closed_at' => now()]);

    $product = Product::create([
        'name' => 'Leche 1L',
        'category_id' => Category::create(['name' => 'Lácteos'])->id,
        'base_unit_id' => Unit::create(['name' => 'Unidad', 'short_name' => 'und'])->id,
    ]);
    $this->variant = Variant::create([
        'product_id' => $product->id, 'sku' => 'LECHE-1', 'barcode' => '7750001', 'qr_code' => 'QR-LECHE-1',
        'price' => Money::fromFloat(4.50, 'PEN'),
    ]);
    $this->register = CashRegister::create(['branch_id' => $this->branch->id, 'name' => 'Caja móvil']);
});

test('a cashier opens the register from the pos itself', function () {
    Livewire::actingAs($this->cashier)->test(PosTerminal::class)
        ->assertSee('Abrir caja y vender')
        ->set('registerId', $this->register->id)
        ->set('openingAmount', '20')
        ->call('openRegister')
        ->assertHasNoErrors()
        ->assertSee('Vender')
        ->assertDontSee('Abrir caja y vender');

    expect(CashRegisterSession::whereNull('closed_at')->where('user_id', $this->cashier->id)->first()->opening_amount)->toEqual(20);
});

test('opening a register that is already open shows the reason', function () {
    CashRegisterSession::create([
        'cash_register_id' => $this->register->id, 'user_id' => User::factory()->create()->id,
        'opened_at' => now(), 'opening_amount' => 0,
    ]);

    Livewire::actingAs($this->cashier)->test(PosTerminal::class)
        ->set('registerId', $this->register->id)
        ->call('openRegister')
        ->assertHasErrors('open');
});

test('scanning an exact code adds the product and clears the search', function () {
    Livewire::actingAs($this->cashier)->test(PosTerminal::class)
        ->set('registerId', $this->register->id)->call('openRegister')
        ->set('searchQuery', '7750001')
        ->call('scanCode', '7750001')
        ->assertSet('searchQuery', '')
        ->assertSet('cart', ["variant_{$this->variant->id}" => ['type' => 'variant', 'id' => $this->variant->id, 'quantity' => 1.0]]);
});

test('scanning an unknown code reports it and leaves the cart alone', function () {
    Livewire::actingAs($this->cashier)->test(PosTerminal::class)
        ->set('registerId', $this->register->id)->call('openRegister')
        ->call('scanCode', 'NO-EXISTE')
        ->assertHasErrors('pos')
        ->assertSet('cart', []);
});

test('quick cash amounts fill the payment line', function () {
    Livewire::actingAs($this->cashier)->test(PosTerminal::class)
        ->set('registerId', $this->register->id)->call('openRegister')
        ->call('scanCode', 'LECHE-1')
        ->call('openPayment')
        ->call('setPaymentAmount', 0, 20)
        ->assertSet('payments.0.amount', 20.0)
        ->call('setPaymentAmount', 0, -5)
        ->assertSet('payments.0.amount', 20.0);
});

test('a product that is not in the catalog is created from the pos and added to the ticket', function () {
    $before = Variant::count();

    Livewire::actingAs($this->cashier)->test(PosTerminal::class)
        ->set('registerId', $this->register->id)->call('openRegister')
        ->set('searchQuery', 'Chicle')
        ->call('openQuickCreate')
        ->assertSet('quickName', 'Chicle')
        ->set('quickPrice', '0.50')
        ->call('quickCreate')
        ->assertHasNoErrors()
        ->assertSet('showQuickCreate', false)
        ->assertSet('searchQuery', '');

    $variant = Variant::latest('id')->first();
    expect(Variant::count())->toBe($before + 1)->and($variant->price->toFloat())->toBe(0.5);
});

test('quick create rejects a missing price and a repeated barcode', function () {
    Livewire::actingAs($this->cashier)->test(PosTerminal::class)
        ->set('registerId', $this->register->id)->call('openRegister')
        ->set('quickName', 'Algo')->set('quickPrice', '0')->set('quickBarcode', '7750001')
        ->call('quickCreate')
        ->assertHasErrors(['quickPrice', 'quickBarcode']);
});
