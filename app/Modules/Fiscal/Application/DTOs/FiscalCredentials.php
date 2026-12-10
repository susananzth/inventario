<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\DTOs;

use SensitiveParameter;

/** Acceso al servicio de emisión. Nunca se serializa ni se registra en logs. */
final readonly class FiscalCredentials
{
    public function __construct(
        public bool $production,
        public string $ruc,
        public ?string $solUser,
        #[SensitiveParameter] public ?string $solPassword,
        #[SensitiveParameter] public ?string $certificate,
    ) {}

    public function __serialize(): array
    {
        return [];
    }

    public function __debugInfo(): array
    {
        return ['production' => $this->production, 'ruc' => $this->ruc];
    }
}
