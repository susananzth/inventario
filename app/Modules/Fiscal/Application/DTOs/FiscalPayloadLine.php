<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\DTOs;

/** Línea gravada del comprobante. Montos totales en céntimos; unitarios con 10 decimales. */
final readonly class FiscalPayloadLine
{
    public function __construct(
        public string $code,
        public string $description,
        public string $unitCode,
        public float $quantity,
        /** Valor unitario sin impuesto. */
        public float $unitValue,
        /** Precio unitario con impuesto. */
        public float $unitPrice,
        public int $baseAmount,
        public int $taxAmount,
        public float $taxPercent,
    ) {}
}
