<?php

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Inventory\Application\Actions\ConfirmTransferAction;
use App\Modules\Inventory\Application\Actions\GetStockAction;
use App\Modules\Inventory\Application\Actions\InitiateTransferAction;
use App\Modules\Inventory\Application\Actions\RegisterMovementAction;
use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Modules\Inventory\Application\DTOs\TransferData;
use App\Modules\Inventory\Application\DTOs\TransferItemData;
use App\Modules\Inventory\Domain\Models\InventoryMovement;
use App\Modules\Identity\Domain\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);

    $this->user = User::factory()->create();
    \App\Modules\Company\Domain\Models\Company::create([
        'name' => 'InvexPyme Default Company',
        'base_currency' => 'USD',
    ]);
    
    $this->branchA = Branch::create(['company_id' => 1, 'name' => 'Branch A', 'address' => 'Test', 'is_active' => true]);
    $this->branchB = Branch::create(['company_id' => 1, 'name' => 'Branch B', 'address' => 'Test', 'is_active' => true]);

    $unit = Unit::create(['name' => 'Pizza', 'short_name' => 'PZ']);
    $category = Category::create(['name' => 'Food']);
    $product = Product::create([
        'name' => 'Margherita',
        'category_id' => $category->id,
        'base_unit_id' => $unit->id,
    ]);
    $this->variant = Variant::create([
        'product_id' => $product->id,
        'sku' => 'PIZ-MAR',
        'qr_code' => 'QR-123456',
    ]);
});

test('it can register movement and stock is isolated by status and branch', function () {
    $action = app(RegisterMovementAction::class);

    // Enter 10 available in Branch A
    $action->execute(new MovementData(
        branch_id: $this->branchA->id,
        variant_id: $this->variant->id,
        batch_id: null,
        user_id: $this->user->id,
        type: 'in',
        quantity: 10,
        cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(15.5),
        status: 'disponible',
        reason: 'Initial load'
    ));

    // Stock query checks
    $stockAction = app(GetStockAction::class);
    
    expect($stockAction->execute($this->branchA->id, $this->variant->id))->toBe(10.0);
    expect($stockAction->execute($this->branchB->id, $this->variant->id))->toBe(0.0);
    expect($stockAction->execute($this->branchA->id, $this->variant->id, null, 'danado'))->toBe(0.0);

    // Register 2 damaged OUT of available -> IN damaged
    $action->execute(new MovementData($this->branchA->id, $this->variant->id, null, $this->user->id, 'out', 2, \App\Shared\Domain\ValueObjects\Money::fromFloat(0), 'disponible', 'Broken'));
    $action->execute(new MovementData($this->branchA->id, $this->variant->id, null, $this->user->id, 'in', 2, \App\Shared\Domain\ValueObjects\Money::fromFloat(0), 'danado', 'Broken pieces'));

    expect($stockAction->execute($this->branchA->id, $this->variant->id))->toBe(8.0);
    expect($stockAction->execute($this->branchA->id, $this->variant->id, null, 'danado'))->toBe(2.0);
});

test('it prevents negative stock for available items', function () {
    $action = app(RegisterMovementAction::class);

    // Try dropping 5 when stock is 0
    expect(function () use ($action) {
        $action->execute(new MovementData(
            branch_id: $this->branchA->id,
            variant_id: $this->variant->id,
            batch_id: null,
            user_id: $this->user->id,
            type: 'out',
            quantity: 5,
            cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0),
            status: 'disponible',
            reason: 'Try to overdraw'
        ));
    })->toThrow(ValidationException::class);
});

test('transfer initiates and consumes in-transit logic correctly', function () {
    $regAction = app(RegisterMovementAction::class);
    $regAction->execute(new MovementData($this->branchA->id, $this->variant->id, null, $this->user->id, 'in', 20, \App\Shared\Domain\ValueObjects\Money::fromFloat(10), 'disponible', 'Load'));

    $initAction = app(InitiateTransferAction::class);
    $transfer = $initAction->execute(new TransferData(
        source_branch_id: $this->branchA->id,
        destination_branch_id: $this->branchB->id,
        user_id: $this->user->id,
        items: [
            new TransferItemData($this->variant->id, null, 5)
        ]
    ));

    $stockAction = app(GetStockAction::class);

    // Source available should be 15
    expect($stockAction->execute($this->branchA->id, $this->variant->id))->toBe(15.0);
    
    // Dest transit should be 5
    expect($stockAction->execute($this->branchB->id, $this->variant->id, null, 'en_transito'))->toBe(5.0);
    
    // Dest available should be 0 safely
    expect($stockAction->execute($this->branchB->id, $this->variant->id))->toBe(0.0);

    // Confirm it
    $confirmAction = app(ConfirmTransferAction::class);
    $confirmAction->execute($transfer, $this->user->id);

    // Transit is cleared, stock arrives at B
    expect($stockAction->execute($this->branchB->id, $this->variant->id, null, 'en_transito'))->toBe(0.0);
    expect($stockAction->execute($this->branchB->id, $this->variant->id))->toBe(5.0);
});
