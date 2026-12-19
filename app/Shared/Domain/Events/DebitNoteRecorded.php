<?php

declare(strict_types=1);

namespace App\Shared\Domain\Events;

/**
 * SUNAT aceptó una nota de débito (cobro adicional) o la baja de una (`reversal`).
 * Lo emite Fiscal; Contabilidad registra o revierte el ingreso. Montos en céntimos.
 */
final readonly class DebitNoteRecorded
{
    public const string INTEREST = '01';

    public const string VALUE_INCREASE = '02';

    public const string PENALTY = '03';

    public function __construct(
        public int $companyId,
        public int $documentId,
        public string $documentNumber,
        public string $reasonCode,
        public string $date,
        public string $currency,
        public int $taxedAmount,
        public int $taxAmount,
        public int $totalAmount,
        public bool $reversal = false,
    ) {}
}
