<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final class SaleData
{
    /**
     * @param  SaleItemData[]  $items
     * @param  SalePaymentData[]  $payments
     */
    public function __construct(
        public readonly int $branch_id,
        public readonly int $cash_register_session_id,
        public readonly int $user_id,
        public readonly ?int $customer_id,
        public readonly Money $subtotal,
        public readonly Money $discount,
        public readonly Money $tax_amount,
        public readonly Money $total,
        public readonly string $payment_condition,
        public readonly array $items,
        public readonly array $payments,
        public readonly ?string $idempotency_key = null,
    ) {}
}
