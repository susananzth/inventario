<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Promotions\Domain\Models\Coupon;
use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Support\RequiresPermission;
use App\Shared\Infrastructure\Tenancy\TenantRule;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class CouponsForm extends Component
{
    use RequiresPermission;

    public ?int $editingId = null;

    public string $code = '';

    public string $discountType = 'fixed';

    public string $discountValue = '';

    public string $minCartAmount = '0';

    public ?string $maxUses = null;

    public string $expiresAt = '';

    public bool $isActive = true;

    public function mount(?int $id = null): void
    {
        $this->requirePermission('promotions.coupons.manage');
        if ($id) {
            $this->editingId = $id;
            $coupon = Coupon::findOrFail($id);
            $this->code = $coupon->code;
            $this->discountType = $coupon->discount_type;
            $this->discountValue = $coupon->discount_type === 'percent'
                ? (string) $coupon->discount_percentage
                : (string) $coupon->discount_amount->toFloat();
            $this->minCartAmount = (string) $coupon->min_cart_amount->toFloat();
            $this->maxUses = (string) $coupon->max_uses;
            $this->expiresAt = $coupon->expires_at ? $coupon->expires_at->format('Y-m-d\TH:i') : '';
            $this->isActive = $coupon->is_active;
        } else {
            $this->generateCode();
        }
    }

    public function generateCode(): void
    {
        $this->requirePermission('promotions.coupons.manage');
        $this->code = strtoupper(Str::random(8));
    }

    public function save()
    {
        $this->requirePermission('promotions.coupons.manage');
        $this->validate([
            'code' => ['required', 'string', 'uppercase', 'max:50', TenantRule::unique('coupons', 'code', $this->editingId)],
            'discountType' => 'required|in:fixed,percent',
            'discountValue' => 'required|numeric|min:0',
            'minCartAmount' => 'required|numeric|min:0',
            'maxUses' => 'nullable|integer|min:1',
            'expiresAt' => 'nullable|date',
            'isActive' => 'boolean',
        ]);

        $currency = config('app.currency', 'PEN');

        $data = [
            'code' => $this->code,
            'discount_type' => $this->discountType,
            'min_cart_amount' => Money::fromFloat((float) $this->minCartAmount, $currency),
            'max_uses' => $this->maxUses === '' || $this->maxUses === null ? null : (int) $this->maxUses,
            'expires_at' => $this->expiresAt ?: null,
            'is_active' => $this->isActive,
        ];

        if ($this->discountType === 'percent') {
            $data['discount_percentage'] = (float) $this->discountValue;
            $data['discount_amount'] = Money::fromFloat(0, $currency);
        } else {
            $data['discount_percentage'] = null;
            $data['discount_amount'] = Money::fromFloat((float) $this->discountValue, $currency);
        }

        Coupon::updateOrCreate(['id' => $this->editingId], $data);

        session()->flash('success', 'Cupón guardado exitosamente.');

        return to_route('promotions.coupons');
    }

    public function render()
    {
        return view('livewire.promotions.coupons-form');
    }
}
