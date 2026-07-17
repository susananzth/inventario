<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\DTOs;

final class BranchData
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $code,
        public readonly ?string $address,
        public readonly bool $is_active,
    ) {
    }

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
