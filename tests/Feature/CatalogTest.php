<?php

use App\Modules\Catalog\Application\Actions\CreateCategoryAction;
use App\Modules\Catalog\Application\Actions\CreateProductAction;
use App\Modules\Catalog\Application\Actions\CreateUnitAction;
use App\Modules\Catalog\Application\DTOs\CategoryData;
use App\Modules\Catalog\Application\DTOs\ProductData;
use App\Modules\Catalog\Application\DTOs\UnitData;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Identity\Application\PermissionResolver;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    PermissionResolver::clearAllCache();
    $this->artisan('db:seed', ['--class' => 'PermissionsSeeder']);
    $this->artisan('db:seed', ['--class' => 'RolesSeeder']);

    $this->adminUser = User::factory()->create([
        'role_id' => Role::where('slug', 'administrador')->first()->id,
    ]);
});

test('can create a unit through action', function () {
    $action = resolve(CreateUnitAction::class);
    $unit = $action->execute(new UnitData('Caja', 'CJ'));

    expect($unit->name)->toBe('Caja');
    expect(Unit::count())->toBe(1);
});

test('can create a category through action', function () {
    $action = resolve(CreateCategoryAction::class);
    $category = $action->execute(new CategoryData('Electronics', null));

    expect($category->name)->toBe('Electronics');
});

test('create product action generates implicit variant when none provided', function () {
    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'PZ']);
    $category = Category::create(['name' => 'Tech']);

    $action = resolve(CreateProductAction::class);

    $dto = ProductData::fromArray([
        'name' => 'Smartphone',
        'description' => 'A smart phone',
        'brand' => 'TechCorp',
        'category_id' => $category->id,
        'base_unit_id' => $unit->id,
        'variants' => [], // NO VARIANTS explicitly sent
        'product_units' => [
            ['unit_id' => $unit->id, 'conversion_factor' => 1],
        ],
    ]);

    $product = $action->execute($dto);

    // Business rule: The product should be created
    expect($product->name)->toBe('Smartphone');

    // Business rule: Implicit variant should have been created
    expect($product->variants)->toHaveCount(1);
    $implicitVariant = $product->variants->first();

    // Auto-generated SKU should exist
    expect($implicitVariant->sku)->not->toBeEmpty();
    expect($implicitVariant->qr_code)->toStartWith('QR-');
});

test('create product action handles explicit variants', function () {
    $unit = Unit::create(['name' => 'Piece', 'short_name' => 'PZ']);

    $action = resolve(CreateProductAction::class);

    $dto = ProductData::fromArray([
        'name' => 'T-Shirt',
        'base_unit_id' => $unit->id,
        'variants' => [
            ['sku' => 'TS-RED-M', 'barcode' => '12345'],
            ['sku' => 'TS-BLU-L', 'barcode' => '67890'],
        ],
    ]);

    $product = $action->execute($dto);

    expect($product->variants)->toHaveCount(2);
    expect($product->variants[0]->sku)->toBe('TS-RED-M');
    expect($product->variants[1]->sku)->toBe('TS-BLU-L');
});

test('product module views are protected by permissions', function () {
    $guest = User::factory()->create();

    $this->actingAs($guest)
        ->get(route('catalog.products'))
        ->assertForbidden();

    $this->actingAs($this->adminUser)
        ->get(route('catalog.products'))
        ->assertOk()
        ->assertSee('Catálogo de Productos');
});

test('unit module views are accessible by admin', function () {
    $this->actingAs($this->adminUser)
        ->get(route('catalog.units'))
        ->assertOk()
        ->assertSee('Unidades de Medida');
});
