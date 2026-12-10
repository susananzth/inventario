<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Http\Livewire;

use App\Modules\Accounting\Domain\Models\Account;
use App\Shared\Infrastructure\Support\HasDatatable;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class AccountsIndex extends Component
{
    use HasDatatable;
    use RequiresPermission;

    protected $listeners = ['accountCreated' => '$refresh'];

    public function mount(): void
    {
        $this->requirePermission('accounting.accounts.manage');
        $this->requireSharedCatalogEditable();
        $this->sortColumn = 'code';
    }

    public function toggleActive(string $code): void
    {
        $this->requirePermission('accounting.accounts.manage');
        $this->requireSharedCatalogEditable();
        $account = Account::findOrFail($code);
        $account->update(['is_active' => ! $account->is_active]);
        $this->resetPage();
    }

    public function render()
    {
        $accounts = Account::when($this->search, function ($q) {
            $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('code', 'like', "%{$this->search}%");
        })
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.accounting.accounts-index', compact('accounts'));
    }
}
