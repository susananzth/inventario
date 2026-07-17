<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Promotions\Domain\Models\Combo;
use App\Modules\Promotions\Domain\Models\ComboItem;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class CombosManage extends Component
{
    use HasDatatable;

    public bool $showModal = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $sku = '';
    public string $price = '';
    public bool $isActive = true;
    public array $comboItems = []; // [['variant_id' => null, 'quantity' => 1]]

    public function mount(): void
    {
        $this->sortColumn = 'name';
    }

    public function openModal(?int $id = null): void
    {
        $this->reset(['name', 'sku', 'price', 'isActive', 'comboItems']);
        $this->editingId = $id;

        if ($id) {
            $combo = Combo::with('items')->findOrFail($id);
            $this->name = $combo->name;
            $this->sku = $combo->sku;
            $this->price = (string) $combo->price;
            $this->isActive = $combo->is_active;
            foreach ($combo->items as $item) {
                $this->comboItems[] = ['variant_id' => $item->variant_id, 'quantity' => (float) $item->quantity];
            }
        }
        
        if(empty($this->comboItems)){
           $this->addEmptyItem();
        }

        $this->showModal = true;
    }
    
    public function addEmptyItem()
    {
        $this->comboItems[] = ['variant_id' => '', 'quantity' => 1];
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'sku' => "required|string|unique:combos,sku,{$this->editingId}",
            'price' => 'required|numeric|min:0',
            'isActive' => 'boolean',
        ]);
        
        $combo = Combo::updateOrCreate(
            ['id' => $this->editingId],
            [
                'name' => $this->name,
                'sku' => $this->sku,
                'price' => $this->price,
                'is_active' => $this->isActive,
            ]
        );

        // Simple Sync MVP
        ComboItem::where('combo_id', $combo->id)->delete();
        foreach($this->comboItems as $item) {
            if (!empty($item['variant_id']) && (float)$item['quantity'] > 0) {
                ComboItem::create([
                    'combo_id' => $combo->id,
                    'variant_id' => $item['variant_id'],
                    'quantity' => (float)$item['quantity']
                ]);
            }
        }

        session()->flash('success', 'Combo guardado exitosamente.');
        $this->showModal = false;
    }

    public function render()
    {
        $combos = Combo::when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.promotions.combos-manage', [
            'combos' => $combos,
            'variants' => Variant::with('product')->get(),
        ]);
    }
}
