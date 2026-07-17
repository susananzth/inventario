<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Promotions\Domain\Models\Promotion;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class PromotionsManage extends Component
{
    use HasDatatable;

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $discountType = 'percent';
    public string $discountValue = '';
    public string $startDate = '';
    public string $endDate = '';
    public bool $isStackable = false;
    public bool $isActive = true;

    // MVP Simple condition (global min cart amount)
    public string $minCartAmount = '0'; 

    public function mount(): void
    {
        $this->sortColumn = 'name';
    }

    public function openModal(?int $id = null): void
    {
        $this->reset(['name', 'discountType', 'discountValue', 'startDate', 'endDate', 'isStackable', 'isActive', 'minCartAmount']);
        $this->editingId = $id;

        if ($id) {
            $promo = Promotion::findOrFail($id);
            $this->name = $promo->name;
            $this->discountType = $promo->discount_type;
            $this->discountValue = (string) $promo->discount_value;
            $this->startDate = $promo->start_date->format('Y-m-d\TH:i');
            $this->endDate = $promo->end_date->format('Y-m-d\TH:i');
            $this->isStackable = $promo->is_stackable;
            $this->isActive = $promo->is_active;
            $this->minCartAmount = (string) ($promo->conditions['min_cart'] ?? 0);
        } else {
            $this->startDate = now()->format('Y-m-d\TH:i');
            $this->endDate = now()->addDays(7)->format('Y-m-d\TH:i');
        }

        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'discountType' => 'required|in:fixed,percent',
            'discountValue' => 'required|numeric|min:0',
            'startDate' => 'required|date',
            'endDate' => 'required|date|after_or_equal:startDate',
            'minCartAmount' => 'nullable|numeric|min:0',
        ]);

        Promotion::updateOrCreate(
            ['id' => $this->editingId],
            [
                'name' => $this->name,
                'discount_type' => $this->discountType,
                'discount_value' => $this->discountValue,
                'start_date' => $this->startDate,
                'end_date' => $this->endDate,
                'is_stackable' => $this->isStackable,
                'is_active' => $this->isActive,
                'conditions' => ['min_cart' => (float)$this->minCartAmount],
            ]
        );

        session()->flash('success', 'Promoción guardada exitosamente.');
        $this->showModal = false;
    }

    public function render()
    {
        $promotions = Promotion::when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.promotions.promotions-manage', compact('promotions'));
    }
}
