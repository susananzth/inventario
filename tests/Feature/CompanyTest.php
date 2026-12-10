<?php

use App\Modules\Company\Application\Actions\AssignUserBranchesAction;
use App\Modules\Company\Application\Actions\CreateBranchAction;
use App\Modules\Company\Application\Actions\DeleteBranchAction;
use App\Modules\Company\Application\Actions\ToggleBranchStatusAction;
use App\Modules\Company\Application\Actions\UpdateBranchAction;
use App\Modules\Company\Application\Actions\UpdateCompanyAction;
use App\Modules\Company\Application\DTOs\BranchData;
use App\Modules\Company\Application\DTOs\CompanyData;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Company\Domain\Models\Company;
use App\Modules\Identity\Application\PermissionResolver;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    PermissionResolver::clearAllCache();
    // La empresa va primero: en modo autoinstalable es la única y todo le pertenece.
    $this->company = Company::create([
        'name' => 'Test Company',
        'base_currency' => 'USD',
    ]);

    $this->artisan('db:seed', ['--class' => 'PermissionsSeeder']);
    $this->artisan('db:seed', ['--class' => 'RolesSeeder']);

    $this->adminUser = User::factory()->create([
        'role_id' => Role::where('slug', 'administrador')->first()->id,
    ]);
});

test('can update company settings via action', function () {
    $action = resolve(UpdateCompanyAction::class);
    $dto = CompanyData::fromArray([
        'name' => 'Updated Company',
        'fiscal_number' => '123456789',
        'base_currency' => 'PEN',
        'fiscal_regime' => 'General',
    ]);

    $updatedCompany = $action->execute($dto);

    expect($updatedCompany->name)->toBe('Updated Company')
        ->and($updatedCompany->base_currency)->toBe('PEN')
        ->and(Company::count())->toBe(1);
});

test('can create branch via action', function () {
    $action = resolve(CreateBranchAction::class);
    $dto = BranchData::fromArray([
        'name' => 'Main Branch',
        'code' => 'MAIN-01',
    ]);

    $branch = $action->execute($dto);

    expect($branch->name)->toBe('Main Branch')
        ->and($branch->company_id)->toBe($this->company->id)
        ->and(Branch::count())->toBe(1);
});

test('can update branch via action', function () {
    $branch = Branch::create([
        'company_id' => $this->company->id,
        'name' => 'Old Name',
    ]);

    $action = resolve(UpdateBranchAction::class);
    $dto = BranchData::fromArray([
        'name' => 'New Name',
        'code' => 'NEW-02',
        'is_active' => false,
    ]);

    $updatedBranch = $action->execute($branch, $dto);

    expect($updatedBranch->name)->toBe('New Name')
        ->and($updatedBranch->is_active)->toBeFalse();
});

test('can toggle branch status', function () {
    $branch = Branch::create([
        'company_id' => $this->company->id,
        'name' => 'Branch',
        'is_active' => true,
    ]);

    $action = resolve(ToggleBranchStatusAction::class);
    $status = $action->execute($branch);

    expect($status)->toBeFalse()
        ->and($branch->fresh()->is_active)->toBeFalse();
});

test('can delete branch via action', function () {
    $branch = Branch::create([
        'company_id' => $this->company->id,
        'name' => 'Branch to delete',
    ]);

    $action = resolve(DeleteBranchAction::class);
    $action->execute($branch);

    expect(Branch::find($branch->id))->toBeNull()
        ->and(Branch::count())->toBe(0);
});

test('can assign user to branches', function () {
    $branch1 = Branch::create([
        'company_id' => $this->company->id,
        'name' => 'Branch 1',
    ]);

    $branch2 = Branch::create([
        'company_id' => $this->company->id,
        'name' => 'Branch 2',
    ]);

    $user = User::factory()->create();

    $action = resolve(AssignUserBranchesAction::class);
    $action->execute($user, [$branch1->id, $branch2->id]);

    expect($user->branches()->count())->toBe(2)
        ->and($user->branches->pluck('id')->toArray())->toHaveCount(2);
});

test('company settings view is protected by permissions', function () {
    $guest = User::factory()->create(); // No role, no explicit permissions

    $this->actingAs($guest)
        ->get(route('company.settings'))
        ->assertForbidden();

    $this->actingAs($this->adminUser)
        ->get(route('company.settings'))
        ->assertOk()
        ->assertSee('Configuración de Empresa');
});

test('branches index is protected by permissions', function () {
    $guest = User::factory()->create();

    $this->actingAs($guest)
        ->get(route('company.branches'))
        ->assertForbidden();

    $this->actingAs($this->adminUser)
        ->get(route('company.branches'))
        ->assertOk()
        ->assertSee('Sucursales y Almacenes');
});
