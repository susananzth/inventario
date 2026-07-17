<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Actions;

use App\Modules\Inventory\Domain\Models\StockAlert;

final class SetStockAlertRulesAction
{
    public function execute(int $branchId, int $variantId, float $minStock, ?float $maxStock = null): StockAlert
    {
        return StockAlert::updateOrCreate(
            [
                'branch_id' => $branchId,
                'variant_id' => $variantId,
            ],
            [
                'min_stock' => $minStock,
                'max_stock' => $maxStock,
            ]
        );
    }
}
