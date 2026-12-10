<?php

use App\Modules\Accounting\Infrastructure\Http\Livewire\AccountsForm;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Application\Actions\AssignBranchUsersAction;
use App\Modules\Company\Application\Actions\AssignUserBranchesAction;
use App\Modules\Company\Application\Actions\UpdateCompanyAction;
use App\Modules\Company\Application\DTOs\CompanyData;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Company\Domain\Models\Company;
use App\Modules\Fiscal\Application\Jobs\SendFiscalDocumentJob;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;
use App\Modules\Identity\Application\Actions\RegisterBusinessAction;
use App\Modules\Identity\Application\DTOs\RegisterBusinessData;
use App\Modules\Identity\Application\PermissionResolver;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\User;
use App\Modules\Identity\Infrastructure\Http\Livewire\RegisterBusiness;
use App\Modules\Sales\Domain\Models\CashRegister;
use App\Modules\Sales\Domain\Models\CashRegisterSession;
use App\Modules\Sales\Domain\Models\Sale;
use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Tenancy\TenantContext;
use App\Shared\Infrastructure\Tenancy\TenantRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * Aislamiento entre empresas en la versión hospedada: una empresa nunca ve ni toca datos de otra.
 */
beforeEach(function () {
    config(['tenancy.mode' => 'multi', 'tenancy.registration' => true]);
    PermissionResolver::clearAllCache();
    $this->artisan('db:seed', ['--class' => 'PermissionsSeeder']);

    $register = resolve(RegisterBusinessAction::class);
    $this->ownerA = $register->execute(new RegisterBusinessData('Bodega A', 'PE', 'Ana', 'ana@a.test', 'secreto123'));
    $this->ownerB = $register->execute(new RegisterBusinessData('Ferretería B', 'VE', 'Beto', 'beto@b.test', 'secreto123'));

    $this->tenant = resolve(TenantContext::class);

    $this->seedCatalog = (fn (User $owner, string $name): Product => $this->tenant->runAs($owner->company_id, function () use ($name) {
        $product = Product::create([
            'name' => $name,
            'category_id' => Category::create(['name' => "Cat {$name}"])->id,
            'base_unit_id' => Unit::create(['name' => 'Unidad', 'short_name' => 'und'])->id,
        ]);
        // El mismo SKU y QR en las dos empresas: la unicidad es por empresa.
        Variant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-1',
            'qr_code' => 'QR-1',
            'price' => Money::fromFloat(5.00, 'PEN'),
        ]);

        return $product;
    }));

    $this->productA = ($this->seedCatalog)($this->ownerA, 'Arroz de A');
    $this->productB = ($this->seedCatalog)($this->ownerB, 'Clavos de B');
    $this->tenant->forget();
});

test('el registro crea empresa, sucursal, roles propios y al dueño como administrador', function () {
    $companyA = Company::find($this->ownerA->company_id);
    $companyB = Company::find($this->ownerB->company_id);

    expect($companyA->base_currency)->toBe('PEN')
        ->and((float) $companyA->tax_rate)->toBe(0.18)
        ->and($companyB->base_currency)->toBe('VES')
        ->and((float) $companyB->tax_rate)->toBe(0.16)
        ->and($this->ownerA->role->slug)->toBe('administrador')
        ->and($this->ownerA->role->company_id)->toBe($companyA->id)
        ->and($this->ownerA->branches()->pluck('company_id')->all())->toBe([$companyA->id])
        ->and(Role::withoutGlobalScopes()->where('slug', 'administrador')->count())->toBe(2);
});

test('cada empresa solo ve sus productos en las consultas y en las pantallas', function () {
    $this->actingAs($this->ownerA);

    expect(Product::pluck('name')->all())->toBe(['Arroz de A'])
        ->and(Variant::count())->toBe(1)
        ->and(User::pluck('email')->all())->toBe(['ana@a.test']);

    $this->get(route('catalog.products'))
        ->assertOk()
        ->assertSee('Arroz de A')
        ->assertDontSee('Clavos de B');
});

test('una empresa no puede abrir un registro de otra por su id', function () {
    $this->actingAs($this->ownerA)
        ->get(route('catalog.products.edit', $this->productB->id))
        ->assertNotFound();
});

test('lo que se crea toma la empresa activa y no puede cambiar de empresa', function () {
    $this->actingAs($this->ownerB);
    $unit = Unit::create(['name' => 'Caja', 'short_name' => 'cja']);

    expect($unit->company_id)->toBe($this->ownerB->company_id);

    $unit->company_id = $this->ownerA->company_id;
    $unit->save();
})->throws(RuntimeException::class, 'no puede cambiar de empresa');

test('en modo multi no se crea nada sin empresa activa', function () {
    Unit::create(['name' => 'Suelta', 'short_name' => 'sl']);
})->throws(RuntimeException::class, 'No hay una empresa activa');

test('las validaciones exists y unique solo miran la empresa activa', function () {
    $this->actingAs($this->ownerA);
    $categoryOfB = Category::withoutGlobalScopes()->where('company_id', $this->ownerB->company_id)->value('id');

    $exists = Validator::make(['category_id' => $categoryOfB], ['category_id' => [TenantRule::exists('categories')]]);
    $unique = Validator::make(['slug' => 'cajero'], ['slug' => [TenantRule::unique('roles', 'slug')]]);
    $uniqueFree = Validator::make(['sku' => 'SKU-NUEVO'], ['sku' => [TenantRule::unique('variants', 'sku')]]);

    expect($exists->fails())->toBeTrue()
        ->and($unique->fails())->toBeTrue()
        ->and($uniqueFree->fails())->toBeFalse();
});

test('la configuración de una empresa no toca a la otra', function () {
    $this->actingAs($this->ownerA);

    resolve(UpdateCompanyAction::class)->execute(CompanyData::fromArray([
        'name' => 'Bodega A renombrada',
        'base_currency' => 'USD',
    ]));

    expect(Company::find($this->ownerA->company_id)->name)->toBe('Bodega A renombrada')
        ->and(Company::find($this->ownerB->company_id)->name)->toBe('Ferretería B')
        ->and(Company::find($this->ownerB->company_id)->base_currency)->toBe('VES');
});

test('los catálogos compartidos no se editan desde una empresa', function () {
    $this->actingAs($this->ownerA);

    Livewire::test(AccountsForm::class)
        ->call('openCreator')
        ->assertForbidden();
});

test('el job fiscal corre con la empresa del comprobante aunque el worker no tenga usuario', function () {
    Company::whereKey($this->ownerB->company_id)->update(['fiscal_number' => '20000000001']);

    $document = $this->tenant->runAs($this->ownerB->company_id, function () {
        FiscalSetting::create(['enabled' => true, 'legal_name' => 'FERRETERIA B SAC']);
        $register = CashRegister::create(['branch_id' => $this->ownerB->branches()->value('branches.id'), 'name' => 'Caja 1']);
        $session = CashRegisterSession::create(['cash_register_id' => $register->id, 'user_id' => $this->ownerB->id]);
        $sale = Sale::create([
            'branch_id' => $register->branch_id,
            'cash_register_session_id' => $session->id,
            'user_id' => $this->ownerB->id,
            'total' => Money::of(1180, 'PEN'),
            'receipt_type' => 'boleta',
        ]);

        return FiscalDocument::create([
            'sale_id' => $sale->id, 'document_type' => '03', 'series' => 'B001', 'number' => 1,
            'issued_at' => now(), 'currency' => 'PEN', 'total_amount' => 1180,
            'customer_doc_type' => '-', 'customer_doc_number' => '-', 'customer_name' => 'CLIENTES VARIOS',
        ]);
    });

    // Se despacha desde una petición de otra empresa (o sin empresa): igual toma la del comprobante.
    $this->actingAs($this->ownerA);
    $job = new SendFiscalDocumentJob($document->id, $document->company_id);
    $this->tenant->forget();
    app()->call($job->handle(...));

    expect(FiscalDocument::withoutGlobalScopes()->find($document->id)->status)->toBe(FiscalStatus::Accepted)
        ->and(Sale::withoutGlobalScopes()->find($document->sale_id)->fiscal_status)->toBe('accepted');
});

test('el registro de negocios solo existe si está abierto', function () {
    config(['tenancy.registration' => false]);
    $this->get('/register')->assertNotFound();

    config(['tenancy.mode' => 'single', 'tenancy.registration' => true]);
    $this->get('/register')->assertNotFound();
});

test('un negocio nuevo se registra y entra a su configuración', function () {
    Livewire::test(RegisterBusiness::class)
        ->set('business_name', 'Librería C')
        ->set('country', 'OTRO')
        ->set('name', 'Carla')
        ->set('email', 'carla@c.test')
        ->set('password', 'secreto123')
        ->set('password_confirmation', 'secreto123')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('start'));

    $user = User::withoutGlobalScopes()->where('email', 'carla@c.test')->firstOrFail();

    expect(Company::find($user->company_id)->name)->toBe('Librería C')
        ->and(Company::find($user->company_id)->base_currency)->toBe('USD')
        ->and(auth()->id())->toBe($user->id);
});

test('no se puede registrar un correo que ya usa otro negocio', function () {
    Livewire::test(RegisterBusiness::class)
        ->set('business_name', 'Copia')
        ->set('name', 'Otro')
        ->set('email', 'ana@a.test')
        ->set('password', 'secreto123')
        ->set('password_confirmation', 'secreto123')
        ->call('submit')
        ->assertHasErrors(['email' => 'unique']);
});

test('no se asignan sucursales ni usuarios de otra empresa', function () {
    $branchOfA = $this->ownerA->branches()->value('branches.id');
    $branchOfB = $this->ownerB->branches()->value('branches.id');

    $this->actingAs($this->ownerA);
    resolve(AssignUserBranchesAction::class)->execute($this->ownerA, [$branchOfA, $branchOfB]);
    resolve(AssignBranchUsersAction::class)->execute(Branch::findOrFail($branchOfA), [$this->ownerA->id, $this->ownerB->id]);

    expect($this->ownerA->branches()->pluck('branches.id')->all())->toBe([$branchOfA])
        ->and(Branch::findOrFail($branchOfA)->users()->pluck('users.id')->all())->toBe([$this->ownerA->id]);
});
