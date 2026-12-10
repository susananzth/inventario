<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final readonly class SalePaymentData
{
    public function __construct(
        public string $payment_method,
        public Money $amount,
        public ?string $reference_number = null,
        public float $exchange_rate = 1.0,
    ) {}
}
