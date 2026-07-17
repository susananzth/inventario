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
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            fiscal_number: $data['fiscal_number'] ?? null,
            base_currency: $data['base_currency'] ?? 'USD',
            fiscal_regime: $data['fiscal_regime'] ?? null,
        );
    }
}
