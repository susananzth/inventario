<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Http\Livewire;

use App\Modules\Accounting\Domain\Models\Entry;
use App\Modules\Sales\Domain\Models\Sale;
use App\Shared\Infrastructure\Support\HasDatatable;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class SalesBookReport extends Component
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
        $entries = Entry::with(['reference', 'details.account'])
            ->where('reference_type', Sale::class)
            ->whereBetween('entry_date', [$this->startDate, $this->endDate])
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.accounting.sales-book-report', compact('entries'));
    }
}
