<?php

declare(strict_types=1);

namespace App\Shared\Application\DTOs;

final readonly class RegisteredCompany
{
    public function __construct(
        public int $companyId,
        public int $mainBranchId,
    ) {}
}
