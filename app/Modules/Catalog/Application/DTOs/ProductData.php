<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

final class ProductData
{
    /**
     * @param array<VariantData> $variants
     * @param array<array{unit_id: int, conversion_factor: float}> $product_units
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $description,
        public readonly ?string $brand,
        public readonly ?int $category_id,
        public readonly int $base_unit_id,
        public readonly array $variants = [],
        public readonly array $product_units = [],
    ) {
    }

    public static function fromArray(array $data): self
    {
        $variants = [];
        if (isset($data['variants']) && is_array($data['variants'])) {
            foreach ($data['variants'] as $v) {
                $variants[] = VariantData::fromArray($v);
            }
        }

        return new self(
            name: $data['name'],
            description: $data['description'] ?? null,
            brand: $data['brand'] ?? null,
            category_id: $data['category_id'] ?? null,
            base_unit_id: (int) $data['base_unit_id'],
            variants: $variants,
            product_units: $data['product_units'] ?? [],
        );
    }
}
