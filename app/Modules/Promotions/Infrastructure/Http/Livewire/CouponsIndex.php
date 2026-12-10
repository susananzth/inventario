<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Infrastructure\Http\Livewire;

use App\Modules\Promotions\Domain\Models\Coupon;
use App\Shared\Infrastructure\Support\HasDatatable;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class CouponsIndex extends Component
{
    use HasDatatable;
    use RequiresPermission;

    public function mount(): void
    {
        $this->requirePermission('promotions.coupons.view');
        $this->sortColumn = 'code';
    }

    public function deleteCoupon(int $id): void
    {
        $this->requirePermission('promotions.coupons.manage');
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();
        session()->flash('success', 'Cupón eliminado exitosamente.');
    }

    public function render()
    {
        $coupons = Coupon::when($this->search, fn ($q) => $q->where('code', 'like', "%{$this->search}%"))
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.promotions.coupons-index', compact('coupons'));
    }
}
