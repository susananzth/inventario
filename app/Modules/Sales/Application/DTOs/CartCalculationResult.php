<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class CartCalculationResult
{
    public function __construct(
        public readonly float $baseSubtotal,
        public readonly float $discountAuto,
        public readonly float $discountCoupon,
        public readonly float $totalDiscount,
        public readonly float $taxAmount, // MVP taxes
        public readonly float $finalTotal,
        public readonly ?string $appliedCoupon = null
    ) {
    }
}
