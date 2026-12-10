<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Domain\Enums;

enum FiscalStatus: string
{
    /** Numerado, esperando envío. */
    case Pending = 'pending';
    /** SUNAT lo aceptó (CDR con código 0). */
    case Accepted = 'accepted';
    /** Aceptado con observaciones (códigos 4000+): es válido. */
    case Observed = 'observed';
    /** Rechazado (códigos 2000–3999): el número queda usado y hay que emitir otro. */
    case Rejected = 'rejected';
    /** No se pudo enviar tras los reintentos: se reenvía con el mismo número. */
    case Failed = 'failed';
    /** Dado de baja ante SUNAT: ya no tiene efecto tributario. */
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Enviando',
            self::Accepted => 'Aceptado',
            self::Observed => 'Aceptado con observaciones',
            self::Rejected => 'Rechazado',
            self::Failed => 'Sin enviar',
            self::Voided => 'Anulado',
        };
    }

    public function isValid(): bool
    {
        return $this === self::Accepted || $this === self::Observed;
    }
}
