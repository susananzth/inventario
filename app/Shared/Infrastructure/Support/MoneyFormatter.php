<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Support;

use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Domain\ValueObjects\Money;

final class MoneyFormatter
{
    /** @var array<string, string> */
    private const array SYMBOLS = [
        'PEN' => 'S/',
        'USD' => '$',
        'VES' => 'Bs.',
        'EUR' => '€',
        'COP' => '$',
        'CLP' => '$',
        'MXN' => '$',
        'ARS' => '$',
    ];

    /** Formatea un monto suelto con la moneda base de la empresa. */
    public static function formatFloat(float $amount, ?string $currency = null): string
    {
        $currency ??= resolve(CompanySettingsProvider::class)->current()->currency;

        return self::format(Money::fromFloat($amount, $currency));
    }

    public static function format(Money $money): string
    {
        $symbol = self::SYMBOLS[$money->currency] ?? $money->currency;

        return $symbol.' '.number_format($money->toFloat(), 2, '.', ',');
    }
}
