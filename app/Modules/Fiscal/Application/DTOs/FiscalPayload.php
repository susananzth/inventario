<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\DTOs;

use App\Modules\Fiscal\Domain\Enums\DocumentType;
use DateTimeImmutable;

/**
 * Comprobante listo para enviar, independiente del proveedor (SUNAT directo u OSE).
 * Montos en céntimos.
 */
final readonly class FiscalPayload
{
    /**
     * @param  FiscalPayloadLine[]  $lines
     */
    public function __construct(
        public DocumentType $documentType,
        public string $series,
        public int $number,
        public DateTimeImmutable $issuedAt,
        public string $currency,
        public FiscalParty $emitter,
        public FiscalParty $customer,
        public array $lines,
        public int $taxedAmount,
        public int $taxAmount,
        public int $totalAmount,
        public string $amountInWords,
        public bool $onCredit = false,
        public ?DateTimeImmutable $dueDate = null,
        /** Comprobante que modifica una nota de crédito o débito. */
        public ?FiscalReference $reference = null,
        /** Soles por unidad de la moneda del comprobante; null en soles o si no hay tasa. */
        public ?float $exchangeRate = null,
    ) {}

    public function correlative(): string
    {
        return (string) $this->number;
    }
}
