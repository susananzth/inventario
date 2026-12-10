<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\DTOs;

final class CompanyData
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $fiscal_number,
        public readonly string $base_currency,
        public readonly ?string $fiscal_regime,
        public readonly float $tax_rate = 0.18,
        public readonly bool $prices_include_tax = true,
        public readonly bool $allow_negative_stock = true,
        public readonly string $receipt_mode = 'on_request',
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            fiscal_number: $data['fiscal_number'] ?? null,
            base_currency: $data['base_currency'] ?? 'USD',
            fiscal_regime: $data['fiscal_regime'] ?? null,
            tax_rate: (float) ($data['tax_rate'] ?? 0.18),
            prices_include_tax: (bool) ($data['prices_include_tax'] ?? true),
            allow_negative_stock: (bool) ($data['allow_negative_stock'] ?? true),
            receipt_mode: $data['receipt_mode'] ?? 'on_request',
        );
    }
}
