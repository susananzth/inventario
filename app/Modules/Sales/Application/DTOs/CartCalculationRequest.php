<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class CartCalculationRequest
{
    /** @param CartItemToCalculate[] $items */
    public function __construct(
        public readonly array $items,
        public readonly ?string $couponCode = null
    ) {
    }
}
