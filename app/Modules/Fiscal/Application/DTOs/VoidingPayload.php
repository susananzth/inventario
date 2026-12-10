<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\DTOs;

use App\Modules\Fiscal\Domain\Enums\DocumentType;
use DateTimeImmutable;

/**
 * Baja de un comprobante. RA (comunicación de baja) para la serie F; RC (resumen diario con
 * estado 3) para la serie B, que además necesita los montos y el cliente del comprobante.
 * Montos en céntimos.
 */
final readonly class VoidingPayload
{
    public function __construct(
        public string $type,
        public DateTimeImmutable $issuedOn,
        public int $sequence,
        public string $reason,
        public FiscalParty $emitter,
        public DocumentType $documentType,
        public string $series,
        public int $number,
        public DateTimeImmutable $documentIssuedAt,
        public string $currency,
        public string $customerDocType,
        public string $customerDocNumber,
        public int $taxedAmount,
        public int $taxAmount,
        public int $totalAmount,
        public ?FiscalReference $reference = null,
        /** Tasa del impuesto en porcentaje (18.0): el resumen diario la exige por línea. */
        public float $taxPercent = 18.0,
    ) {}

    /** RA-20261210-1 */
    public function identifier(): string
    {
        return $this->type.'-'.$this->issuedOn->format('Ymd').'-'.$this->sequence;
    }
}
