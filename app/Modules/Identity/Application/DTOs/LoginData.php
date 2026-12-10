<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\DTOs;

final class LoginData
{
    public function __construct(
        public string $email,
        public string $password,
        public bool $remember = false
    ) {}

    /**
     * @param  array{email: string, password: string, remember?: bool}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            email: $data['email'],
            password: $data['password'],
            remember: $data['remember'] ?? false
        );
    }
}
