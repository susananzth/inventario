<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

final class UnitData
{
    public function __construct(
        public readonly string $name,
        public readonly string $short_name,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            short_name: $data['short_name'],
        );
    }
}
