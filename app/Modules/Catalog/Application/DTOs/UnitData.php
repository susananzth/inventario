<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

final readonly class UnitData
{
    public function __construct(
        public string $name,
        public string $short_name,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            short_name: $data['short_name'],
        );
    }
}
