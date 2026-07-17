<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Actions;

use App\Modules\Inventory\Domain\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Builder;

final class GetKardexQueryAction
{
    public function execute(?int $branchId = null, ?int $variantId = null, string $status = 'disponible'): Builder
    {
        $query = InventoryMovement::with(['variant.product', 'batch', 'user', 'branch'])
            ->where('status', $status)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        if ($branchId !== null) {
            $query->where('branch_id', $branchId);
        }

        if ($variantId !== null) {
            $query->where('variant_id', $variantId);
        }

        return $query;
    }
}
