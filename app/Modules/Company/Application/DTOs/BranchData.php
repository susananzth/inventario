<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\DTOs;

final readonly class BranchData
{
    public function __construct(
        public string $name,
        public ?string $code,
        public ?string $address,
        public bool $is_active,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            code: $data['code'] ?? null,
            address: $data['address'] ?? null,
            is_active: (bool) ($data['is_active'] ?? true),
        );
    }
}
