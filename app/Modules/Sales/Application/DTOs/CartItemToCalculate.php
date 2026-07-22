<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class CartItemToCalculate
{
    public function __construct(
        public readonly ?int $variantId,
        public readonly ?int $comboId,
        public readonly float $quantity,
        public readonly \App\Shared\Domain\ValueObjects\Money $unitPrice,
    ) {
    }
}
