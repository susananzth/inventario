<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Application\Actions\DeleteUnitAction;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class UnitIndex extends Component
{
    use HasDatatable;

    public function mount(): void
    {
        if (!auth()->user()?->hasPermissionTo('catalog.units.view')) {
            abort(403);
        }
    }

    public function deleteUnit(int $id, DeleteUnitAction $action): void
    {
        if (!auth()->user()?->hasPermissionTo('catalog.units.delete')) {
            abort(403);
        }

        try {
            $unit = Unit::findOrFail($id);
            $action->execute($unit);
            session()->flash('success', 'Unidad eliminada correctamente.');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $query = Unit::query();

        if ($this->search) {
            $query->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('short_name', 'like', '%' . $this->search . '%');
        }

        $query->orderBy($this->sortColumn ?? 'name', $this->sortDirection);

        return view('livewire.catalog.units-index', [
            'units' => $query->paginate($this->perPage),
        ]);
    }
}
