<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Domain\Enums;

/** Motivos de la nota de crédito (catálogo 09 de SUNAT). */
enum CreditNoteReason: string
{
    case Cancellation = '01';
    case WrongRuc = '02';
    case WrongDescription = '03';
    case GlobalDiscount = '04';
    case ItemDiscount = '05';
    case TotalReturn = '06';
    case ItemReturn = '07';
    case Bonus = '08';
    case ValueDecrease = '09';
    case Other = '10';

    public function label(): string
    {
        return match ($this) {
            self::Cancellation => 'Anulación de la operación',
            self::WrongRuc => 'Anulación por error en el RUC',
            self::WrongDescription => 'Corrección por error en la descripción',
            self::GlobalDiscount => 'Descuento global',
            self::ItemDiscount => 'Descuento por ítem',
            self::TotalReturn => 'Devolución total',
            self::ItemReturn => 'Devolución por ítem',
            self::Bonus => 'Bonificación',
            self::ValueDecrease => 'Disminución en el valor',
            self::Other => 'Otros conceptos',
        };
    }
}
