<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final readonly class SaleItemData
{
    public function __construct(
        public ?int $variant_id,
        public float $quantity,
        public Money $unit_price,
        public Money $subtotal,
        public ?int $combo_id = null,
    ) {}
}
