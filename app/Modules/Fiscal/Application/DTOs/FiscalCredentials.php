<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\DTOs;

use App\Modules\Fiscal\Domain\Models\FiscalSetting;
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
        public ?string $oseUrl = null,
        #[SensitiveParameter] public ?string $oseToken = null,
    ) {}

    public static function fromSettings(FiscalSetting $settings, string $ruc): self
    {
        return new self(
            production: $settings->isProduction(),
            ruc: $ruc,
            solUser: $settings->sol_user,
            solPassword: $settings->sol_password,
            certificate: $settings->certificate,
            oseUrl: $settings->ose_url,
            oseToken: $settings->ose_token,
        );
    }

    public function __serialize(): array
    {
        return [];
    }

    public function __debugInfo(): array
    {
        return ['production' => $this->production, 'ruc' => $this->ruc];
    }
}
