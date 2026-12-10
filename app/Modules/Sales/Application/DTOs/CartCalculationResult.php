<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final class CartCalculationResult
{
    public function __construct(
        public readonly Money $baseSubtotal,
        public readonly Money $discountAuto,
        public readonly Money $discountCoupon,
        public readonly Money $totalDiscount,
        public readonly Money $taxAmount, // MVP taxes
        public readonly Money $finalTotal,
        public readonly ?string $appliedCoupon = null,
        /** Base imponible: total sin impuesto, ya con descuentos. */
        public readonly ?Money $netSubtotal = null,
    ) {}
}
