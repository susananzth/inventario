<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Http\Livewire;

use App\Modules\Identity\Application\Actions\DeleteRoleAction;
use App\Modules\Identity\Domain\Models\Role;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class RoleIndex extends Component
{
    use HasDatatable;

    public function mount(): void
    {
        if (!auth()->user()?->hasPermissionTo('identity.roles.view')) {
            abort(403, 'No tienes permiso para ver los roles y permisos del sistema.');
        }
    }

    public function deleteRole(int $roleId, DeleteRoleAction $action)
    {
        if (!auth()->user()?->hasPermissionTo('identity.roles.delete')) {
            session()->flash('error', 'No tienes permiso para realizar esta acción.');
            return;
        }

        $role = Role::findOrFail($roleId);

        try {
            $action->execute($role);
            session()->flash('success', 'Rol eliminado correctamente.');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $roles = Role::query()
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('slug', 'like', '%' . $this->search . '%');
            })
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.identity.roles-index', [
            'roles' => $roles,
        ]);
    }
}
