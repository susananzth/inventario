<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Gateways;

use App\Modules\Fiscal\Application\Contracts\FiscalGateway;
use App\Modules\Fiscal\Application\DTOs\FiscalCredentials;
use App\Modules\Fiscal\Application\DTOs\FiscalPayload;
use App\Modules\Fiscal\Application\DTOs\GatewayResult;
use App\Modules\Fiscal\Application\DTOs\VoidingPayload;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;

/** Elige el proveedor de la empresa activa: SUNAT directo (Greenter) o un OSE (Nubefact). */
final readonly class GatewayResolver implements FiscalGateway
{
    public function __construct(
        private GreenterGateway $direct,
        private NubefactGateway $ose,
    ) {}

    public function send(FiscalPayload $payload, FiscalCredentials $credentials): GatewayResult
    {
        return $this->gateway()->send($payload, $credentials);
    }

    public function void(VoidingPayload $payload, FiscalCredentials $credentials): GatewayResult
    {
        return $this->gateway()->void($payload, $credentials);
    }

    public function voidStatus(VoidingPayload $payload, string $ticket, FiscalCredentials $credentials): GatewayResult
    {
        return $this->gateway()->voidStatus($payload, $ticket, $credentials);
    }

    private function gateway(): FiscalGateway
    {
        return FiscalSetting::current()->usesOse() ? $this->ose : $this->direct;
    }
}
