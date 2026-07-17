<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Inventory\Application\Actions\GetStockAction;
use App\Modules\Inventory\Application\Actions\ReclassifyStockAction;
use App\Modules\Company\Domain\Models\Branch;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class EvaluationStockManager extends Component
{
    public $evaluations = [];
    public bool $showModal = false;
    
    // Process form
    public ?int $selectedBranchId = null;
    public ?int $selectedVariantId = null;
    public string $selectedVariantName = '';
    public float $maxQuantity = 0;
    public string $quantity = '';
    public string $newCondition = 'disponible';
    
    public function mount(GetStockAction $getStock): void
    {
        if (!auth()->user()?->hasPermissionTo('inventory.movements.create')) {
            abort(403);
        }
        $this->loadEvaluations($getStock);
    }

    public function loadEvaluations(GetStockAction $getStock): void
    {
        $this->evaluations = [];
        $branches = Branch::all();
        $variants = Variant::with('product')->get();

        // In a real app we'd group by movement sum query. For MVP, we iterate branches & variants if small,
        // or query sums directly.
        $results = \App\Modules\Inventory\Domain\Models\InventoryMovement::where('status', 'en_evaluacion')
            ->selectRaw('branch_id, variant_id, sum(case when type="in" then quantity else -quantity end) as qty')
            ->groupBy('branch_id', 'variant_id')
            ->having('qty', '>', 0)
            ->with(['branch', 'variant.product'])
            ->get();

        $this->evaluations = $results;
    }

    public function openProcessModal(int $branchId, int $variantId, float $qty, string $variantName): void
    {
        $this->selectedBranchId = $branchId;
        $this->selectedVariantId = $variantId;
        $this->maxQuantity = $qty;
        $this->selectedVariantName = $variantName;
        $this->quantity = (string) $qty;
        $this->showModal = true;
    }

    public function process(ReclassifyStockAction $action, GetStockAction $getStock): void
    {
        $this->validate([
            'quantity' => "required|numeric|min:0.0001|max:{$this->maxQuantity}",
            'newCondition' => 'required|in:disponible,danado',
        ]);

        try {
            $action->execute(
                $this->selectedBranchId,
                $this->selectedVariantId,
                (float) $this->quantity,
                $this->newCondition,
                auth()->id()
            );

            session()->flash('success', 'Stock reclasificado correctamente.');
            $this->showModal = false;
            $this->loadEvaluations($getStock);
        } catch (\Exception $e) {
            $this->addError('process', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.inventory.evaluation-stock-manager');
    }
}
