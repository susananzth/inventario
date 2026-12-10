<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Http\Livewire;

use App\Modules\Accounting\Domain\Models\Entry;
use App\Shared\Infrastructure\Support\HasDatatable;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class PurchasesBookReport extends Component
{
    use HasDatatable;
    use RequiresPermission;

    public string $startDate = '';

    public string $endDate = '';

    public function mount(): void
    {
        $this->requirePermission('accounting.books.view');
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->endOfMonth()->toDateString();
        $this->sortColumn = 'entry_date';
    }

    public function render()
    {
        // For Phase 10 we will use App\Modules\Purchases\Domain\Models\Purchase,
        // For now this will just be prepared and empty.
        $entries = Entry::with(['details.account'])
            ->where('reference_type', 'App\\Modules\\Purchases\\Domain\\Models\\Purchase')
            ->whereBetween('entry_date', [$this->startDate, $this->endDate])
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.accounting.purchases-book-report', compact('entries'));
    }
}
