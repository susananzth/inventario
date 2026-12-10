<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

final readonly class VariantData
{
    public function __construct(
        public ?string $sku, // Can be null if we auto-generate
        public ?string $barcode,
        public ?array $attributes,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            sku: $data['sku'] ?? null,
            barcode: $data['barcode'] ?? null,
            attributes: $data['attributes'] ?? null,
        );
    }
}
