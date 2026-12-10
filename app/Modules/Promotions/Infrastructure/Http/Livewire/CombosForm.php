<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Promotions\Domain\Models\Combo;
use App\Modules\Promotions\Domain\Models\ComboItem;
use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Support\RequiresPermission;
use App\Shared\Infrastructure\Tenancy\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class CombosForm extends Component
{
    use RequiresPermission;

    public ?int $editingId = null;

    public string $name = '';

    public string $sku = '';

    public string $price = '';

    public bool $isActive = true;

    public array $comboItems = [];

    public function mount(?int $id = null): void
    {
        $this->requirePermission('promotions.combos.manage');
        if ($id) {
            $this->editingId = $id;
            $combo = Combo::with('items')->findOrFail($id);
            $this->name = $combo->name;
            $this->sku = $combo->sku;
            $this->price = (string) $combo->price->toFloat();
            $this->isActive = $combo->is_active;
            foreach ($combo->items as $item) {
                $this->comboItems[] = ['variant_id' => $item->variant_id, 'quantity' => (float) $item->quantity];
            }
        }

        if (empty($this->comboItems)) {
            $this->addEmptyItem();
        }
    }

    public function addEmptyItem()
    {
        $this->requirePermission('promotions.combos.manage');
        $this->comboItems[] = ['variant_id' => '', 'quantity' => 1];
    }

    public function save()
    {
        $this->requirePermission('promotions.combos.manage');
        $this->validate([
            'name' => 'required|string|max:255',
            'sku' => ['required', 'string', TenantRule::unique('combos', 'sku', $this->editingId)],
            'price' => 'required|numeric|min:0',
            'isActive' => 'boolean',
        ]);

        $combo = Combo::updateOrCreate(
            ['id' => $this->editingId],
            [
                'name' => $this->name,
                'sku' => $this->sku,
                'price' => Money::fromFloat((float) $this->price, config('app.currency', 'PEN')),
                'is_active' => $this->isActive,
            ]
        );

        ComboItem::where('combo_id', $combo->id)->delete();
        foreach ($this->comboItems as $item) {
            if (! empty($item['variant_id']) && (float) $item['quantity'] > 0) {
                ComboItem::create([
                    'combo_id' => $combo->id,
                    'variant_id' => $item['variant_id'],
                    'quantity' => (float) $item['quantity'],
                ]);
            }
        }

        session()->flash('success', 'Combo guardado exitosamente.');

        return to_route('promotions.combos');
    }

    public function render()
    {
        return view('livewire.promotions.combos-form', [
            'variants' => Variant::with('product')->get(),
        ]);
    }
}
