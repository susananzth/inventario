<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Promotions\Domain\Models\Promotion;
use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class PromotionsForm extends Component
{
    use RequiresPermission;

    public ?int $editingId = null;

    public string $name = '';

    public string $discountType = 'percent';

    public string $discountValue = '';

    public string $startDate = '';

    public string $endDate = '';

    public bool $isStackable = false;

    public bool $isActive = true;

    public string $minCartAmount = '0';

    public function mount(?int $id = null): void
    {
        $this->requirePermission('promotions.auto.manage');
        if ($id) {
            $this->editingId = $id;
            $promo = Promotion::findOrFail($id);
            $this->name = $promo->name;
            $this->discountType = $promo->discount_type;
            $this->discountValue = $promo->discount_type === 'percent'
                ? (string) $promo->discount_percentage
                : (string) $promo->discount_amount->toFloat();
            $this->startDate = $promo->start_date->format('Y-m-d\TH:i');
            $this->endDate = $promo->end_date->format('Y-m-d\TH:i');
            $this->isStackable = $promo->is_stackable;
            $this->isActive = $promo->is_active;

            $this->minCartAmount = (string) ($promo->conditions['min_cart'] ?? 0);
        } else {
            $this->startDate = now()->format('Y-m-d\TH:i');
            $this->endDate = now()->addDays(7)->format('Y-m-d\TH:i');
        }
    }

    public function save()
    {
        $this->requirePermission('promotions.auto.manage');
        $this->validate([
            'name' => 'required|string|max:255',
            'discountType' => 'required|in:fixed,percent',
            'discountValue' => 'required|numeric|min:0',
            'startDate' => 'required|date',
            'endDate' => 'required|date|after_or_equal:startDate',
            'minCartAmount' => 'nullable|numeric|min:0',
        ]);

        $currency = config('app.currency', 'PEN');

        $data = [
            'name' => $this->name,
            'discount_type' => $this->discountType,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'is_stackable' => $this->isStackable,
            'is_active' => $this->isActive,
            'conditions' => ['min_cart' => (float) $this->minCartAmount],
        ];

        if ($this->discountType === 'percent') {
            $data['discount_percentage'] = (float) $this->discountValue;
            $data['discount_amount'] = Money::fromFloat(0, $currency);
        } else {
            $data['discount_percentage'] = null;
            $data['discount_amount'] = Money::fromFloat((float) $this->discountValue, $currency);
        }

        Promotion::updateOrCreate(['id' => $this->editingId], $data);

        session()->flash('success', 'Promoción guardada exitosamente.');

        return redirect()->route('promotions.auto');
    }

    public function render()
    {
        return view('livewire.promotions.promotions-form');
    }
}
