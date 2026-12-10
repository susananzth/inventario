<?php

declare(strict_types=1);

namespace App\Shared\Application\DTOs;

/**
 * Configuración comercial de la empresa que otros módulos necesitan leer.
 */
final readonly class CompanySettings
{
    public const string RECEIPT_ALWAYS = 'always';

    public const string RECEIPT_ON_REQUEST = 'on_request';

    public function __construct(
        public string $currency = 'PEN',
        public float $taxRate = 0.18,
        public bool $pricesIncludeTax = true,
        public bool $allowNegativeStock = true,
        public string $receiptMode = self::RECEIPT_ON_REQUEST,
        public ?string $fiscalNumber = null,
    ) {}
}
