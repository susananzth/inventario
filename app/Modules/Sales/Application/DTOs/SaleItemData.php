<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class SaleItemData
{
    public function __construct(
        public readonly ?int $variant_id,
        public readonly float $quantity,
        public readonly float $unit_price,
        public readonly float $subtotal,
        public readonly ?int $combo_id = null,
    ) {
    }
}
