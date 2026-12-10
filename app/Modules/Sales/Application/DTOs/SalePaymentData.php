<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class SalePaymentData
{
    public function __construct(
        public readonly string $payment_method,
        public readonly \App\Shared\Domain\ValueObjects\Money $amount,
        public readonly ?string $reference_number = null,
        public readonly float $exchange_rate = 1.0,
    ) {
    }
}
