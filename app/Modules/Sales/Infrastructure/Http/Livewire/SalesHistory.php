<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure\Http\Livewire;

use App\Modules\Sales\Application\Actions\ProcessSaleReturnAction;
use App\Modules\Sales\Application\DTOs\SaleReturnData;
use App\Modules\Sales\Application\DTOs\SaleReturnItemData;
use App\Modules\Sales\Domain\Models\Sale;
use App\Shared\Application\Contracts\FiscalDocumentIssuer;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class SalesHistory extends Component
{
    use HasDatatable;

    public bool $showReturnModal = false;

    public ?Sale $selectedSale = null;

    public array $returnItems = []; // [sale_item_id => ['qty' => 0, 'condition' => 'en_evaluacion']]

    public string $returnReason = '';

    public function mount(): void
    {
        if (! auth()->user()?->hasPermissionTo('sales.history.view')) {
            abort(403);
        }
        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';
    }

    public function openReturnModal(int $saleId): void
    {
        $this->selectedSale = Sale::with('items.variant.product')->findOrFail($saleId);
        $this->returnItems = [];
        foreach ($this->selectedSale->items as $item) {
            $this->returnItems[$item->id] = [
                'qty' => 0,
                'max' => $item->quantity, // Simplified max, ideal is quantity - already returned
                'condition' => 'en_evaluacion',
            ];
        }
        $this->showReturnModal = true;
    }

    public function processReturn(ProcessSaleReturnAction $action): void
    {
        $this->validate([
            'returnReason' => 'required|string|min:3',
        ]);

        $itemsToReturn = [];
        foreach ($this->returnItems as $itemId => $data) {
            if ((float) $data['qty'] > 0) {
                $itemsToReturn[] = new SaleReturnItemData(
                    sale_item_id: $itemId,
                    quantity: (float) $data['qty'],
                    inventory_condition: $data['condition']
                );
            }
        }

        if (empty($itemsToReturn)) {
            $this->addError('returnItems', 'Debe seleccionar al menos un producto y cantidad para devolver.');

            return;
        }

        try {
            $action->execute(new SaleReturnData(
                sale_id: $this->selectedSale->id,
                user_id: auth()->id(),
                reason: $this->returnReason,
                items: $itemsToReturn
            ));

            session()->flash('success', 'Devolución procesada correctamente y notificada al almacén.');
            $this->showReturnModal = false;
        } catch (\Exception $e) {
            $this->addError('returnItems', $e->getMessage());
        }
    }

    public function retryFiscalEmission(int $saleId, FiscalDocumentIssuer $issuer): void
    {
        if (! auth()->user()?->hasPermissionTo('sales.history.view')) {
            abort(403);
        }

        $sale = Sale::findOrFail($saleId);

        if (in_array($sale->fiscal_status, ['failed', 'rejected', 'voided'], true)) {
            $issuer->retryForSale($sale->id);
            session()->flash('success', 'Comprobante enviado de nuevo a SUNAT.');
        }
    }

    public function render()
    {
        $sales = Sale::with(['user', 'session.cashRegister', 'payments'])
            ->when($this->search, function ($q) {
                $q->where('id', 'like', '%'.$this->search.'%')
                    ->orWhereHas('user', function ($uq) {
                        $uq->where('name', 'like', '%'.$this->search.'%');
                    });
            })
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.sales.sales-history', [
            'sales' => $sales,
        ]);
    }
}
