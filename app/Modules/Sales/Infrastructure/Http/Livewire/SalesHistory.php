<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure\Http\Livewire;

use App\Modules\Sales\Domain\Models\Sale;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class SalesHistory extends Component
{
    use HasDatatable;

    public function mount(): void
    {
        if (!auth()->user()?->hasPermissionTo('sales.history.view')) {
            abort(403);
        }
        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';
    }

    public function render()
    {
        $sales = Sale::with(['user', 'session.cashRegister', 'payments'])
            ->when($this->search, function ($q) {
                $q->where('id', 'like', '%' . $this->search . '%')
                  ->orWhereHas('user', function ($uq) {
                      $uq->where('name', 'like', '%' . $this->search . '%');
                  });
            })
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.sales.sales-history', [
            'sales' => $sales,
        ]);
    }
}
