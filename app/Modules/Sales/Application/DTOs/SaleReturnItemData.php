<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class SaleReturnItemData
{
    public function __construct(
        public readonly int $sale_item_id,
        public readonly float $quantity,
        public readonly string $inventory_condition // 'disponible', 'danado', 'en_evaluacion'
    ) {
    }
}
