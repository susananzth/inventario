<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class CartCalculationResult
{
    public function __construct(
        public readonly \App\Shared\Domain\ValueObjects\Money $baseSubtotal,
        public readonly \App\Shared\Domain\ValueObjects\Money $discountAuto,
        public readonly \App\Shared\Domain\ValueObjects\Money $discountCoupon,
        public readonly \App\Shared\Domain\ValueObjects\Money $totalDiscount,
        public readonly \App\Shared\Domain\ValueObjects\Money $taxAmount, // MVP taxes
        public readonly \App\Shared\Domain\ValueObjects\Money $finalTotal,
        public readonly ?string $appliedCoupon = null
    ) {
    }
}
