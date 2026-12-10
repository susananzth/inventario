<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final readonly class PricedCart
{
    /** @param  list<PricedCartLine>  $lines */
    public function __construct(
        public array $lines,
        public CartCalculationResult $totals,
    ) {}
}
