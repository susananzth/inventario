<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Promotions\Domain\Models\Combo;
use App\Shared\Infrastructure\Support\HasDatatable;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class CombosIndex extends Component
{
    use HasDatatable;
    use RequiresPermission;

    public function mount(): void
    {
        $this->requirePermission('promotions.combos.view');
        $this->sortColumn = 'name';
    }

    public function deleteCombo(int $id): void
    {
        $this->requirePermission('promotions.combos.manage');
        // Simple logic for consistency with confirming modals
        $combo = Combo::findOrFail($id);
        $combo->delete();
        session()->flash('success', 'Combo eliminado exitosamente.');
    }

    public function render()
    {
        $combos = Combo::when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.promotions.combos-index', compact('combos'));
    }
}
