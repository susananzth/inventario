<?php

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Identity\Application\Actions\RequestPasswordResetAction;
use App\Modules\Identity\Application\Actions\ResetPasswordAction;
use App\Modules\Identity\Application\DTOs\RequestPasswordResetData;
use App\Modules\Identity\Application\DTOs\ResetPasswordData;
use App\Modules\Identity\Domain\Models\User;
use App\Modules\Inventory\Application\Actions\GetStockAction;
use App\Modules\Inventory\Infrastructure\Http\Livewire\MovementForm;
use App\Modules\Sales\Application\Actions\OpenRegisterAction;
use App\Modules\Sales\Domain\Models\CashRegister;
use App\Modules\Sales\Infrastructure\Http\Livewire\PosTerminal;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);
    $this->admin = User::factory()->create([
        'role_id' => User::where('email', 'admin@invexpyme.com')->value('role_id'),
    ]);
});

test('a user can request a password reset link', function () {
    Notification::fake();
    $user = User::factory()->create();

    $message = resolve(RequestPasswordResetAction::class)->execute(new RequestPasswordResetData($user->email));

    Notification::assertSentTo($user, ResetPassword::class);
    expect($message)->toBeString();
});

test('a user can set a new password with a valid token', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    resolve(ResetPasswordAction::class)->execute(new ResetPasswordData(
        email: $user->email,
        password: 'nueva-clave-segura-123',
        passwordConfirmation: 'nueva-clave-segura-123',
        token: $token,
    ));

    expect(Hash::check('nueva-clave-segura-123', $user->fresh()->password))->toBeTrue();
});

test('the pos search finds products by name, sku and barcode', function () {
    $product = Product::create([
        'name' => 'Aceite Primor 1L',
        'category_id' => Category::create(['name' => 'Aceites'])->id,
        'base_unit_id' => Unit::create(['name' => 'Unidad', 'short_name' => 'und'])->id,
    ]);
    Variant::create([
        'product_id' => $product->id, 'sku' => 'ACE-001', 'barcode' => '7750000000011',
        'qr_code' => 'QR-ACE', 'price' => Money::fromFloat(9.5, 'PEN'),
    ]);

    $register = CashRegister::create(['branch_id' => Branch::query()->value('id'), 'name' => 'Caja test']);
    resolve(OpenRegisterAction::class)->execute($register, $this->admin->id, 0);

    foreach (['Primor', 'ACE-001', '7750000000011'] as $term) {
        Livewire::actingAs($this->admin)->test(PosTerminal::class)
            ->set('searchQuery', $term)
            ->assertSee('Aceite Primor 1L');
    }
});

test('the manual stock adjustment form registers an entry', function () {
    $product = Product::create([
        'name' => 'Fideos 500g',
        'category_id' => Category::create(['name' => 'Pastas'])->id,
        'base_unit_id' => Unit::create(['name' => 'Unidad', 'short_name' => 'und'])->id,
    ]);
    $variant = Variant::create(['product_id' => $product->id, 'sku' => 'FID-1', 'qr_code' => 'QR-FID']);
    $branch = Branch::query()->first();

    Livewire::actingAs($this->admin)->test(MovementForm::class)
        ->set('type', 'in')
        ->set('branch_id', $branch->id)
        ->set('variant_id', $variant->id)
        ->set('quantity', '12')
        ->set('reason', 'Conteo inicial')
        ->call('save')
        ->assertHasNoErrors();

    expect(resolve(GetStockAction::class)->execute($branch->id, $variant->id))->toBe(12.0);
});
