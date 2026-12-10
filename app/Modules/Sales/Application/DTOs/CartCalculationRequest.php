<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final readonly class CartCalculationRequest
{
    /** @param CartItemToCalculate[] $items */
    public function __construct(
        public array $items,
        public ?string $couponCode = null
    ) {}
}
