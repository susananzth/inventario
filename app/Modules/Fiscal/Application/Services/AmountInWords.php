<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Services;

/**
 * Importe en letras para la leyenda 1000 del comprobante: «SON CIENTO VEINTE CON 50/100 SOLES».
 */
final class AmountInWords
{
    private const array UNITS = [
        '', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE',
        'DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE',
        'VEINTE', 'VEINTIUNO', 'VEINTIDOS', 'VEINTITRES', 'VEINTICUATRO', 'VEINTICINCO', 'VEINTISEIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE',
    ];

    private const array TENS = ['', '', '', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];

    private const array HUNDREDS = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

    private const array CURRENCIES = [
        'PEN' => 'SOLES',
        'USD' => 'DÓLARES AMERICANOS',
        'EUR' => 'EUROS',
        'VES' => 'BOLÍVARES',
    ];

    public function format(int $cents, string $currency): string
    {
        $integer = intdiv(abs($cents), 100);
        $decimals = abs($cents) % 100;
        $words = $integer === 0 ? 'CERO' : $this->number($integer);

        return sprintf('SON %s CON %02d/100 %s', $words, $decimals, self::CURRENCIES[$currency] ?? $currency);
    }

    private function number(int $n): string
    {
        if ($n >= 1_000_000) {
            $millions = intdiv($n, 1_000_000);
            $rest = $n % 1_000_000;
            $head = $millions === 1 ? 'UN MILLON' : $this->apocopate($this->number($millions)).' MILLONES';

            return trim($head.' '.($rest > 0 ? $this->number($rest) : ''));
        }

        if ($n >= 1000) {
            $thousands = intdiv($n, 1000);
            $rest = $n % 1000;
            $head = $thousands === 1 ? 'MIL' : $this->apocopate($this->number($thousands)).' MIL';

            return trim($head.' '.($rest > 0 ? $this->number($rest) : ''));
        }

        if ($n === 100) {
            return 'CIEN';
        }

        if ($n > 100) {
            $rest = $n % 100;

            return trim(self::HUNDREDS[intdiv($n, 100)].' '.($rest > 0 ? $this->number($rest) : ''));
        }

        if ($n < 30) {
            return self::UNITS[$n];
        }

        $unit = $n % 10;

        return self::TENS[intdiv($n, 10)].($unit > 0 ? ' Y '.self::UNITS[$unit] : '');
    }

    /** «VEINTIUNO MIL» → «VEINTIUN MIL», «UNO MILLONES» → «UN MILLONES». */
    private function apocopate(string $words): string
    {
        return (string) preg_replace(['/VEINTIUNO$/', '/UNO$/'], ['VEINTIUN', 'UN'], $words);
    }
}
