<?php

declare(strict_types=1);

namespace App\Shared\Application\DTOs;

use DateTimeImmutable;

/**
 * Lo que el módulo Fiscal necesita de una venta para emitir su comprobante.
 * Lo arma Sales; Fiscal no lee sus tablas. Montos en céntimos.
 */
final readonly class FiscalSaleData
{
    public const string RECEIPT_BOLETA = 'boleta';

    public const string RECEIPT_FACTURA = 'factura';

    /**
     * @param  FiscalSaleLine[]  $lines
     */
    public function __construct(
        public int $saleId,
        public int $companyId,
        public int $branchId,
        public DateTimeImmutable $issuedAt,
        public string $currency,
        public ?string $receiptType,
        public string $customerDocType,
        public string $customerDocNumber,
        public ?string $customerName,
        public ?string $customerAddress,
        public int $netAmount,
        public int $taxAmount,
        public int $totalAmount,
        public float $taxRate,
        public bool $onCredit,
        public ?DateTimeImmutable $dueDate,
        public array $lines,
    ) {}
}
