<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Actions;

use App\Modules\Inventory\Domain\Models\InventoryMovement;

final class GetStockAction
{
    /**
     * Calculates the projected available stock using the CQS pattern.
     */
    public function execute(int $branchId, int $variantId, ?int $batchId = null, string $status = 'disponible'): float
    {
        $query = InventoryMovement::where('branch_id', $branchId)
            ->where('variant_id', $variantId)
            ->where('status', $status);

        if ($batchId !== null) {
            $query->where('batch_id', $batchId);
        }

        $in = (clone $query)->where('type', 'in')->sum('quantity');
        $out = (clone $query)->where('type', 'out')->sum('quantity');

        return (float) ($in - $out);
    }
}
