<?php

declare(strict_types=1);

namespace App\Shared\Application\DTOs;

use DateTimeImmutable;

/**
 * Devolución de una venta, para su nota de crédito. Las líneas llevan lo devuelto a precio
 * de lista (antes del descuento global de la venta). Montos en céntimos.
 */
final readonly class FiscalReturnData
{
    /**
     * @param  FiscalSaleLine[]  $lines
     */
    public function __construct(
        public int $returnId,
        public int $saleId,
        public DateTimeImmutable $issuedAt,
        public string $reason,
        /** Con esta devolución ya no queda nada por devolver de la venta. */
        public bool $completesSale,
        public array $lines,
        /** Lo que se reembolsó al cliente: es el total de la nota de crédito. */
        public ?int $refundAmount = null,
    ) {}
}
