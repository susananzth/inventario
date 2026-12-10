<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Http\Livewire;

use App\Modules\Company\Application\Actions\AssignUserBranchesAction;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Identity\Domain\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class BranchAssignUsers extends Component
{
    public User $user;

    public array $selectedBranchIds = [];

    public function mount(int $userId): void
    {
        if (! auth()->user()?->hasPermissionTo('company.branches.assign')) {
            abort(403, 'No tienes permiso para asignar sucursales a usuarios.');
        }

        $this->user = User::findOrFail($userId);
        $this->selectedBranchIds = $this->user->branches()->pluck('branches.id')->toArray();
    }

    public function save(AssignUserBranchesAction $action)
    {
        if (! auth()->user()?->hasPermissionTo('company.branches.assign')) {
            abort(403, 'No tienes permiso para asignar sucursales.');
        }

        $action->execute($this->user, array_map('intval', $this->selectedBranchIds));

        session()->flash('success', 'Sucursales asignadas al usuario con éxito.');

        return redirect()->route('identity.users'); // TODO: Or whichever user index route
    }

    public function render()
    {
        return view('livewire.company.branches-assign', [
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }
}
