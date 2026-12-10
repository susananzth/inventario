<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\DTOs;

final readonly class RegisterBusinessData
{
    public function __construct(
        public string $businessName,
        public string $country,
        public string $ownerName,
        public string $email,
        public string $password,
    ) {}
}
