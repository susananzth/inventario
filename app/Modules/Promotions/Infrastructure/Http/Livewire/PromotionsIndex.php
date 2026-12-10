<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Promotions\Domain\Models\Promotion;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class PromotionsIndex extends Component
{
    use HasDatatable;

    public function mount(): void
    {
        $this->sortColumn = 'name';
    }

    public function deletePromotion(int $id): void
    {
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
