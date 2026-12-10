<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\DTOs;

final class RequestPasswordResetData
{
    public function __construct(
        public string $email
    ) {}

    /**
     * @param  array{email: string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            email: $data['email']
        );
    }
}
