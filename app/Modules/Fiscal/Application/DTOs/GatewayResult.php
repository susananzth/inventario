<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\DTOs;

use App\Modules\Fiscal\Domain\Enums\FiscalStatus;

/**
 * Respuesta del proveedor. `retryable` indica un fallo temporal (red, servicio caído,
 * códigos 0100–1999): se reintenta con el mismo número.
 */
final readonly class GatewayResult
{
    /**
     * @param  string[]  $notes
     * @param  array<string, string>  $links  Enlaces del OSE (pdf, xml, cdr).
     */
    public function __construct(
        public ?FiscalStatus $status,
        public ?string $code = null,
        public ?string $description = null,
        public array $notes = [],
        public ?string $xml = null,
        public ?string $cdr = null,
        public ?string $hash = null,
        public bool $retryable = false,
        /** Ticket de una baja que SUNAT procesa después. */
        public ?string $ticket = null,
        public array $links = [],
    ) {}

    public static function accepted(?string $xml = null, ?string $cdr = null, ?string $hash = null, string $description = 'Aceptado'): self
    {
        return new self(FiscalStatus::Accepted, '0', $description, [], $xml, $cdr, $hash);
    }

    public static function retry(string $description, ?string $code = null, ?string $xml = null): self
    {
        return new self(null, $code, $description, [], $xml, retryable: true);
    }
}
