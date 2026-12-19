<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final readonly class SaleData
{
    /**
     * @param  SaleItemData[]  $items
     * @param  SalePaymentData[]  $payments
     */
    public function __construct(
        public int $branch_id,
        public int $cash_register_session_id,
        public int $user_id,
        public ?int $customer_id,
        public Money $subtotal,
        public Money $discount,
        public Money $tax_amount,
        public Money $total,
        public string $payment_condition,
        public array $items,
        public array $payments,
        public ?string $idempotency_key = null,
        /** boleta, factura o null (sin comprobante). */
        public ?string $receipt_type = null,
        public ?string $customer_doc_type = null,
        public ?string $customer_doc_number = null,
        public ?string $customer_name = null,
        public ?string $customer_address = null,
    ) {}
}
