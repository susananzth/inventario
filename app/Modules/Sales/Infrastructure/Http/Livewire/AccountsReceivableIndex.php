<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure\Http\Livewire;

use App\Modules\Sales\Application\Actions\RegisterAccountPaymentAction;
use App\Modules\Sales\Domain\Models\AccountsReceivable;
use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Support\HasDatatable;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class AccountsReceivableIndex extends Component
{
    use HasDatatable;
    use RequiresPermission;

    public bool $showPaymentModal = false;

    public ?int $selectedAccountId = null;

    public string $paymentAmount = '';

    public string $paymentMethod = 'efectivo';

    public float $maxPayable = 0;

    public function mount(): void
    {
        $this->requirePermission('sales.history.view');
        // Enforce permissions (using a placeholder generic for demo or proper ones if defined)
        $this->sortColumn = 'due_date';
        $this->sortDirection = 'asc';
    }

    public function openPaymentModal(int $accountId, float $total, float $paid): void
    {
        $this->requirePermission('sales.credits.collect');
        $this->selectedAccountId = $accountId;
        $this->maxPayable = $total - $paid;
        $this->paymentAmount = (string) $this->maxPayable;
        $this->showPaymentModal = true;
    }

    public function processPayment(RegisterAccountPaymentAction $action): void
    {
        $this->requirePermission('sales.credits.collect');
        $this->validate([
            'paymentAmount' => "required|numeric|min:0.01|max:{$this->maxPayable}",
            'paymentMethod' => 'required|string',
        ]);

        try {
            $account = AccountsReceivable::findOrFail($this->selectedAccountId);
            $action->execute($account, auth()->id(), Money::fromFloat((float) $this->paymentAmount), $this->paymentMethod);

            session()->flash('success', 'Abono registrado exitosamente.');
            $this->showPaymentModal = false;
        } catch (\Exception $e) {
            $this->addError('payment', $e->getMessage());
        }
    }

    public function render()
    {
        $accounts = AccountsReceivable::with(['sale.user'])
            ->whereIn('status', ['pending', 'partial'])
            ->when($this->search, function ($q) {
                $q->whereHas('sale', function ($sq) {
                    $sq->where('id', 'like', "%{$this->search}%");
                });
            })
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.sales.accounts-receivable-index', [
            'accounts' => $accounts,
        ]);
    }
}
