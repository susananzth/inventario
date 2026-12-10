<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final class SalePaymentData
{
    public function __construct(
        public readonly string $payment_method,
        public readonly Money $amount,
        public readonly ?string $reference_number = null,
        public readonly float $exchange_rate = 1.0,
    ) {}
}
