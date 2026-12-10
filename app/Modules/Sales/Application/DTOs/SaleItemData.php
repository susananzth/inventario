<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class SaleItemData
{
    public function __construct(
        public readonly ?int $variant_id,
        public readonly float $quantity,
        public readonly \App\Shared\Domain\ValueObjects\Money $unit_price,
        public readonly \App\Shared\Domain\ValueObjects\Money $subtotal,
        public readonly ?int $combo_id = null,
    ) {
    }
}
