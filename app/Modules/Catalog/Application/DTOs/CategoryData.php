<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

final class CategoryData
{
    public function __construct(
        public readonly string $name,
        public readonly ?int $parent_id,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            parent_id: $data['parent_id'] ?? null,
        );
    }
}
