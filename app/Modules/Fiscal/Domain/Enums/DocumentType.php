<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Domain\Enums;

/** Tipos de comprobante (catálogo 01 de SUNAT). */
enum DocumentType: string
{
    case Factura = '01';
    case Boleta = '03';
    case CreditNote = '07';
    case DebitNote = '08';

    public function label(): string
    {
        return match ($this) {
            self::Factura => 'Factura',
            self::Boleta => 'Boleta',
            self::CreditNote => 'Nota de crédito',
            self::DebitNote => 'Nota de débito',
        };
    }

    /** Serie que se crea sola la primera vez (F001, B001…). */
    public function defaultSeries(): string
    {
        return match ($this) {
            self::Factura => 'F001',
            self::Boleta => 'B001',
            self::CreditNote => 'FC01',
            self::DebitNote => 'FD01',
        };
    }

    /** Las series de facturas empiezan con F y las de boletas con B. */
    public function seriesPrefix(): string
    {
        return match ($this) {
            self::Factura, self::CreditNote, self::DebitNote => 'F',
            self::Boleta => 'B',
        };
    }
}
