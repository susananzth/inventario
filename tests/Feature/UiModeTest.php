<?php

use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Catalog\Infrastructure\Http\Livewire\StartWizard;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\User;
use App\Shared\Infrastructure\Navigation\ModuleMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);
    $this->user = User::factory()->create([
        'role_id' => User::where('email', 'admin@invexpyme.com')->value('role_id'),
    ]);
});

test('simple mode shows the shop menu in plain words and order', function () {
    $menu = ModuleMenu::getGroupedItems($this->user);

    expect(array_keys($menu))->toBe([''])
        ->and(collect($menu[''])->pluck('label')->all())->toBe(['Vender', 'Productos', 'Stock', 'Caja', 'Reportes', 'Ajustes']);
});

test('advanced mode shows the full grouped menu', function () {
    $this->user->forceFill(['ui_mode' => 'advanced'])->save();

    $menu = ModuleMenu::getGroupedItems($this->user->refresh());

    expect($menu)->toHaveKeys(['Ventas', 'Inventario', 'Contabilidad']);
});

test('the user switches mode and the home goes to the pos in simple mode', function () {
    $this->actingAs($this->user)->post('/ui-mode')->assertRedirect('/');
    expect($this->user->refresh()->isSimpleMode())->toBeFalse();

    $this->actingAs($this->user)->get('/')->assertRedirect(route('identity.roles'));

    $this->actingAs($this->user)->post('/ui-mode');
    $this->actingAs($this->user->refresh())->get('/')->assertRedirect(route('sales.pos'));
});

test('a guest cannot switch the mode', function () {
    $this->post('/ui-mode')->assertRedirect(route('login'));
});

test('the start wizard loads sample products by trade and does not duplicate them', function () {
    $component = Livewire\Livewire::actingAs($this->user)->test(StartWizard::class);

    $before = Product::count();
    $component->call('loadSamples', 'bodega')->assertSee('se cargaron 7 productos');
    expect(Product::count())->toBe($before + 7);

    $component->call('loadSamples', 'bodega')->assertSee('ya estaban cargados');
    expect(Product::count())->toBe($before + 7);

    $variant = Variant::where('sku', 'like', 'BOD-%')->first();
    expect($variant->price->amount)->toBeGreaterThan(0);

    $component->call('loadSamples', 'inexistente');
    expect(Product::count())->toBe($before + 7);
});

test('a user without product permission cannot open the wizard', function () {
    $role = Role::create(['name' => 'Sin permisos', 'slug' => 'sin-permisos']);
    $user = User::factory()->create(['role_id' => $role->id]);

    $this->actingAs($user)->get(route('start'))->assertForbidden();
});
