<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Http\Livewire;

use App\Modules\Inventory\Application\Actions\GetKardexQueryAction;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class KardexReport extends Component
{
    use HasDatatable;

    public string $statusFilter = 'disponible';
    public ?int $branchFilter = null;
    public ?int $variantFilter = null;

    public function mount(): void
    {
        if (!auth()->user()?->hasPermissionTo('inventory.kardex.view')) {
            abort(403);
        }
        
        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    public function render(GetKardexQueryAction $queryAction)
    {
        $query = $queryAction->execute(
            branchId: $this->branchFilter ? (int) $this->branchFilter : null,
            variantId: $this->variantFilter ? (int) $this->variantFilter : null,
            status: $this->statusFilter
        );

        return view('livewire.inventory.kardex-report', [
            'movements' => $query->paginate($this->perPage),
        ]);
    }
}
