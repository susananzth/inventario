<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final readonly class SaleReturnItemData
{
    public function __construct(
        public int $sale_item_id,
        public float $quantity,
        public string $inventory_condition // 'disponible', 'danado', 'en_evaluacion'
    ) {}
}
