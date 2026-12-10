<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final class SaleItemData
{
    public function __construct(
        public readonly ?int $variant_id,
        public readonly float $quantity,
        public readonly Money $unit_price,
        public readonly Money $subtotal,
        public readonly ?int $combo_id = null,
    ) {}
}
