<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Http\Livewire;

use App\Modules\Company\Application\Actions\DeleteBranchAction;
use App\Modules\Company\Application\Actions\ToggleBranchStatusAction;
use App\Modules\Company\Domain\Models\Branch;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class BranchIndex extends Component
{
    use HasDatatable;

    public function mount(): void
    {
        if (!auth()->user()?->hasPermissionTo('company.branches.view')) {
            abort(403, 'No tienes permiso para ver las sucursales.');
        }
        
        $this->sortColumn = 'name';
    }

    public function toggleStatus(int $id, ToggleBranchStatusAction $action): void
    {
        if (!auth()->user()?->hasPermissionTo('company.branches.edit')) {
            abort(403);
        }

        $branch = Branch::findOrFail($id);
        $action->execute($branch);
    }

    public function deleteBranch(int $id, DeleteBranchAction $action): void
    {
        if (!auth()->user()?->hasPermissionTo('company.branches.delete')) {
            abort(403);
        }

        $branch = Branch::findOrFail($id);
        $action->execute($branch);

        session()->flash('success', 'Sucursal eliminada correctamente.');
    }

    public function render()
    {
        $query = Branch::query();

        if ($this->search) {
            $query->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('code', 'like', '%' . $this->search . '%');
        }

        $query->orderBy($this->sortColumn, $this->sortDirection);

        return view('livewire.company.branches-index', [
            'branches' => $query->paginate($this->perPage),
        ]);
    }
}
