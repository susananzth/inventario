<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Contracts;

use App\Modules\Fiscal\Application\DTOs\FiscalCredentials;
use App\Modules\Fiscal\Application\DTOs\FiscalPayload;
use App\Modules\Fiscal\Application\DTOs\GatewayResult;

/**
 * Envía un comprobante a SUNAT (directo) o a un OSE/PSE. No lanza excepciones por
 * respuestas del servicio: las devuelve en el resultado.
 */
interface FiscalGateway
{
    public function send(FiscalPayload $payload, FiscalCredentials $credentials): GatewayResult;
}
