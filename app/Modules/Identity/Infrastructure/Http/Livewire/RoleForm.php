<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Http\Livewire;

use App\Modules\Identity\Application\Actions\CreateRoleAction;
use App\Modules\Identity\Application\Actions\UpdateRoleAction;
use App\Modules\Identity\Application\DTOs\RoleData;
use App\Modules\Identity\Domain\Models\Permission;
use App\Modules\Identity\Domain\Models\Role;
use App\Shared\Infrastructure\Tenancy\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class RoleForm extends Component
{
    public ?Role $role = null;

    public bool $isEdit = false;

    public string $name = '';

    public string $slug = '';

    public array $selectedPermissionIds = [];

    public function mount(?int $id = null): void
    {
        if ($id !== null) {
            if (! auth()->user()?->hasPermissionTo('identity.roles.edit')) {
                abort(403, 'No tienes permiso para editar roles.');
            }
            $this->role = Role::findOrFail($id);
            $this->isEdit = true;
            $this->name = $this->role->name;
            $this->slug = $this->role->slug;
            $this->selectedPermissionIds = $this->role->permissions()->pluck('permissions.id')->toArray();
        } else {
            if (! auth()->user()?->hasPermissionTo('identity.roles.create')) {
                abort(403, 'No tienes permiso para crear roles.');
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'selectedPermissionIds' => ['array'],
            'selectedPermissionIds.*' => ['exists:permissions,id'],
        ];

        if (! $this->isEdit) {
            $rules['slug'] = ['required', 'string', 'max:255', TenantRule::unique('roles', 'slug')];
        } elseif ($this->role && ! $this->role->is_system) {
            $rules['slug'] = ['required', 'string', 'max:255', TenantRule::unique('roles', 'slug', $this->role->id)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'slug' => 'identificador (slug)',
            'selectedPermissionIds' => 'permisos',
        ];
    }

    public function save(CreateRoleAction $createAction, UpdateRoleAction $updateAction)
    {
        $this->validate();

        $dto = RoleData::fromArray([
            'name' => $this->name,
            'slug' => $this->slug,
            'permission_ids' => array_map(intval(...), $this->selectedPermissionIds),
        ]);

        if ($this->isEdit && $this->role) {
            $updateAction->execute($this->role, $dto);
            session()->flash('success', 'Rol actualizado con éxito.');
        } else {
            $createAction->execute($dto);
            session()->flash('success', 'Rol creado con éxito.');
        }

        return to_route('identity.roles');
    }

    public function render()
    {
        $permissionsByModule = Permission::all()->groupBy('module');

        return view('livewire.identity.roles-form', [
            'permissionsByModule' => $permissionsByModule,
        ]);
    }
}
