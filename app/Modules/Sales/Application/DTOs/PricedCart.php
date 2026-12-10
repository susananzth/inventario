<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class PricedCart
{
    /** @param  list<PricedCartLine>  $lines */
    public function __construct(
        public readonly array $lines,
        public readonly CartCalculationResult $totals,
    ) {}
}
