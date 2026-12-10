<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Promotions\Domain\Models\Promotion;
use App\Shared\Infrastructure\Support\HasDatatable;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class PromotionsIndex extends Component
{
    use HasDatatable;
    use RequiresPermission;

    public function mount(): void
    {
        $this->requirePermission('promotions.auto.view');
        $this->sortColumn = 'name';
    }

    public function deletePromotion(int $id): void
    {
        $this->requirePermission('promotions.auto.manage');
        $promo = Promotion::findOrFail($id);
        $promo->delete();
        session()->flash('success', 'Promoción eliminada exitosamente.');
    }

    public function render()
    {
        $promotions = Promotion::when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.promotions.promotions-index', compact('promotions'));
    }
}
