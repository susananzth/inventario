<?php

declare(strict_types=1);

namespace App\Shared\Application\DTOs;

/**
 * Configuración comercial de la empresa que otros módulos necesitan leer.
 */
final class CompanySettings
{
    public const RECEIPT_ALWAYS = 'always';

    public const RECEIPT_ON_REQUEST = 'on_request';

    public function __construct(
        public readonly string $currency = 'PEN',
        public readonly float $taxRate = 0.18,
        public readonly bool $pricesIncludeTax = true,
        public readonly bool $allowNegativeStock = true,
        public readonly string $receiptMode = self::RECEIPT_ON_REQUEST,
    ) {}
}
