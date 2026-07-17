<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Promotions\Domain\Models\Coupon;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Illuminate\Support\Str;

#[Layout('components.layouts.app')]
final class CouponsManage extends Component
{
    use HasDatatable;

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $code = '';
    public string $discountType = 'fixed';
    public string $discountValue = '';
    public ?string $maxUses = null;
    public ?string $expiresAt = '';
    public string $minCartAmount = '0';
    public bool $isActive = true;

    public function mount(): void
    {
        $this->sortColumn = 'code';
    }

    public function openModal(?int $id = null): void
    {
        $this->reset(['code', 'discountType', 'discountValue', 'maxUses', 'expiresAt', 'minCartAmount', 'isActive']);
        $this->editingId = $id;

        if ($id) {
            $coupon = Coupon::findOrFail($id);
            $this->code = $coupon->code;
            $this->discountType = $coupon->discount_type;
            $this->discountValue = (string) $coupon->discount_value;
            $this->maxUses = $coupon->max_uses ? (string) $coupon->max_uses : null;
            $this->expiresAt = $coupon->expires_at?->format('Y-m-d\TH:i');
            $this->minCartAmount = (string) $coupon->min_cart_amount;
            $this->isActive = $coupon->is_active;
        } else {
            $this->code = strtoupper(Str::random(10));
        }

        $this->showModal = true;
    }

    public function generateCode(): void
    {
        $this->code = strtoupper(Str::random(10));
    }

    public function save(): void
    {
        $this->validate([
            'code' => "required|string|max:50|unique:coupons,code,{$this->editingId}",
            'discountType' => 'required|in:fixed,percent',
            'discountValue' => 'required|numeric|min:0',
            'maxUses' => 'nullable|integer|min:1',
            'expiresAt' => 'nullable|date',
            'minCartAmount' => 'required|numeric|min:0',
        ]);

        Coupon::updateOrCreate(
            ['id' => $this->editingId],
            [
                'code' => strtoupper($this->code),
                'discount_type' => $this->discountType,
                'discount_value' => $this->discountValue,
                'max_uses' => $this->maxUses === '' || $this->maxUses === null ? null : (int)$this->maxUses,
                'expires_at' => empty($this->expiresAt) ? null : $this->expiresAt,
                'min_cart_amount' => $this->minCartAmount,
                'is_active' => $this->isActive,
            ]
        );

        session()->flash('success', 'Cupón guardado exitosamente.');
        $this->showModal = false;
    }

    public function render()
    {
        $coupons = Coupon::when($this->search, fn($q) => $q->where('code', 'like', "%{$this->search}%"))
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.promotions.coupons-manage', compact('coupons'));
    }
}
