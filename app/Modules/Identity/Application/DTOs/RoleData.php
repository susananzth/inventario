<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\DTOs;

final class RoleData
{
    /**
     * @param  int[]  $permissionIds
     */
    public function __construct(
        public string $name,
        public string $slug,
        public array $permissionIds = []
    ) {}

    /**
     * @param  array{name: string, slug: string, permission_ids?: int[]}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            slug: $data['slug'],
            permissionIds: $data['permission_ids'] ?? []
        );
    }
}
