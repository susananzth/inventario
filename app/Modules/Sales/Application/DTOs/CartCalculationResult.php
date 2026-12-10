<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final readonly class CartCalculationResult
{
    public function __construct(
        public Money $baseSubtotal,
        public Money $discountAuto,
        public Money $discountCoupon,
        public Money $totalDiscount,
        public Money $taxAmount, // MVP taxes
        public Money $finalTotal,
        public ?string $appliedCoupon = null,
        /** Base imponible: total sin impuesto, ya con descuentos. */
        public ?Money $netSubtotal = null,
    ) {}
}
