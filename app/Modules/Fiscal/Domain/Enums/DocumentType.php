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

    /** Serie que se crea sola la primera vez: F001, B001, FC01, BC01, FD01, BD01. */
    public function defaultSeries(string $prefix = 'F'): string
    {
        return match ($this) {
            self::Factura => 'F001',
            self::Boleta => 'B001',
            self::CreditNote => $prefix.'C01',
            self::DebitNote => $prefix.'D01',
        };
    }

    /** Primera letra de la serie: F para facturas, B para boletas; las notas siguen a su comprobante. */
    public function seriesPrefix(?string $notePrefix = null): string
    {
        return match ($this) {
            self::Factura => 'F',
            self::Boleta => 'B',
            self::CreditNote, self::DebitNote => $notePrefix ?? 'F',
        };
    }

    public function isNote(): bool
    {
        return $this === self::CreditNote || $this === self::DebitNote;
    }
}
