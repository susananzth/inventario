<?php

declare(strict_types=1);

namespace App\Shared\Application\DTOs;

/**
 * Línea de una venta tal como la necesita el comprobante. Montos en céntimos.
 */
final readonly class FiscalSaleLine
{
    public function __construct(
        public string $code,
        public string $description,
        public float $quantity,
        /** Total cobrado por la línea antes del descuento global, con el impuesto según la configuración. */
        public int $lineAmount,
        public string $unitCode = 'NIU',
    ) {}
}
