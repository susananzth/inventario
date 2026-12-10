<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Domain\Enums;

/** Motivos de la nota de débito (catálogo 10 de SUNAT) que usa un comercio. */
enum DebitNoteReason: string
{
    case LateInterest = '01';
    case ValueIncrease = '02';
    case Penalty = '03';

    public function label(): string
    {
        return match ($this) {
            self::LateInterest => 'Intereses por mora',
            self::ValueIncrease => 'Aumento en el valor',
            self::Penalty => 'Penalidades u otros conceptos',
        };
    }
}
