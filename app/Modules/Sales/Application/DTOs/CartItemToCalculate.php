<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final class CartItemToCalculate
{
    public function __construct(
        public readonly ?int $variantId,
        public readonly ?int $comboId,
        public readonly float $quantity,
        public readonly Money $unitPrice,
    ) {}
}
