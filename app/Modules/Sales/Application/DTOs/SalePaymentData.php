<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class SalePaymentData
{
    public function __construct(
        public readonly string $payment_method,
        public readonly float $amount,
        public readonly ?string $reference_number = null,
    ) {
    }
}
