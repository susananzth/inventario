<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final readonly class CartItemToCalculate
{
    public function __construct(
        public ?int $variantId,
        public ?int $comboId,
        public float $quantity,
        public Money $unitPrice,
    ) {}
}
