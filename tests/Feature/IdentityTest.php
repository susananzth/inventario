<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Actions\CreateRoleAction;
use App\Modules\Identity\Application\Actions\DeleteRoleAction;
use App\Modules\Identity\Application\Actions\UpdateRoleAction;
use App\Modules\Identity\Application\Actions\LoginAction;
use App\Modules\Identity\Application\Actions\ToggleTwoFactorAction;
use App\Modules\Identity\Application\DTOs\RoleData;
use App\Modules\Identity\Application\DTOs\LoginData;
use App\Modules\Identity\Domain\Models\Permission;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\User;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    \App\Modules\Identity\Application\PermissionResolver::clearAllCache();
});

test('permissions seeder scans and seeds permissions correctly', function () {
    $this->seed(PermissionsSeeder::class);

    $this->assertDatabaseHas('permissions', [
        'key' => 'identity.roles.view',
        'module' => 'Identity',
    ]);
});

test('roles seeder registers base roles and grants admin all permissions', function () {
    $this->seed(PermissionsSeeder::class);
    $this->seed(RolesSeeder::class);

    $this->assertDatabaseHas('roles', ['slug' => 'administrador', 'is_system' => true]);
    $this->assertDatabaseHas('roles', ['slug' => 'gerente', 'is_system' => true]);
    $this->assertDatabaseHas('roles', ['slug' => 'cajero', 'is_system' => true]);

    $adminRole = Role::where('slug', 'administrador')->first();
    $allPermissionsCount = Permission::count();

    expect($adminRole->permissions)->toHaveCount($allPermissionsCount);
});

test('permission resolver respects the order of precedence correctly', function () {
    $this->seed(PermissionsSeeder::class);
    $this->seed(RolesSeeder::class);

    $cajeroRole = Role::where('slug', 'cajero')->first();
    $permView = Permission::where('key', 'identity.roles.view')->first();
    $permCreate = Permission::where('key', 'identity.roles.create')->first();

    $cajeroRole->permissions()->sync([$permView->id]);

    $user = User::factory()->create([
        'role_id' => $cajeroRole->id,
    ]);

    expect($user->hasPermissionTo('identity.roles.view'))->toBeTrue();
    expect($user->hasPermissionTo('identity.roles.create'))->toBeFalse();

    $user->userPermissions()->attach($permCreate->id, ['type' => 'grant']);
    
    App\Modules\Identity\Application\PermissionResolver::clearAllCache();
    expect($user->hasPermissionTo('identity.roles.create'))->toBeTrue();

    $user->userPermissions()->attach($permView->id, ['type' => 'deny']);
    
    App\Modules\Identity\Application\PermissionResolver::clearAllCache();
    expect($user->hasPermissionTo('identity.roles.view'))->toBeFalse();
});

test('login action logs in valid users and rejects invalid credentials', function () {
    $user = User::factory()->create([
        'password' => Hash::make('secret123'),
    ]);

    $action = new LoginAction();

    $dto = LoginData::fromArray([
        'email' => $user->email,
        'password' => 'secret123',
    ]);
    
    $loggedInUser = $action->execute($dto);
    expect($loggedInUser->id)->toBe($user->id);

    $invalidDto = LoginData::fromArray([
        'email' => $user->email,
        'password' => 'wrong-pass',
    ]);

    expect(fn () => $action->execute($invalidDto))->toThrow(ValidationException::class);
});

test('role actions can create, update, and delete roles while protecting system roles', function () {
    $this->seed(PermissionsSeeder::class);
    $perm = Permission::first();

    // 1. Create
    $createAction = new CreateRoleAction();
    $dto = RoleData::fromArray([
        'name' => 'Custom Role',
        'slug' => 'custom-role',
        'permission_ids' => [$perm->id],
    ]);

    $role = $createAction->execute($dto);
    expect($role->name)->toBe('Custom Role')
        ->and($role->is_system)->toBeFalse()
        ->and($role->permissions->pluck('id')->all())->toContain($perm->id);

    // 2. Update
    $updateAction = new UpdateRoleAction();
    $updateDto = RoleData::fromArray([
        'name' => 'Updated Custom Role',
        'slug' => 'updated-custom-slug',
        'permission_ids' => [],
    ]);

    $updatedRole = $updateAction->execute($role, $updateDto);
    expect($updatedRole->name)->toBe('Updated Custom Role')
        ->and($updatedRole->slug)->toBe('updated-custom-slug')
        ->and($updatedRole->fresh()->permissions)->toBeEmpty();

    // 3. Delete
    $deleteAction = new DeleteRoleAction();
    $deleteAction->execute($updatedRole);
    $this->assertDatabaseMissing('roles', ['id' => $role->id]);

    // 4. Guard system role delete
    $systemRole = Role::create([
        'name' => 'System System',
        'slug' => 'sys-sys',
        'is_system' => true,
    ]);

    expect(fn () => $deleteAction->execute($systemRole))->toThrow(ValidationException::class);
});

test('two factor auth toggle stub changes user status', function () {
    $user = User::factory()->create();
    $action = new ToggleTwoFactorAction();

    expect($user->two_factor_confirmed_at)->toBeNull();

    $isConfirmed = $action->execute($user);
    expect($isConfirmed)->toBeTrue()
        ->and($user->two_factor_confirmed_at)->not->toBeNull()
        ->and($user->two_factor_secret)->not->toBeNull();

    $isConfirmed = $action->execute($user);
    expect($isConfirmed)->toBeFalse()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->two_factor_secret)->toBeNull();
});
