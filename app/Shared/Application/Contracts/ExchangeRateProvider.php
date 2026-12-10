<?php

declare(strict_types=1);

namespace App\Shared\Application\Contracts;

use DateTimeInterface;

/** Tipo de cambio vigente en una fecha. Lo implementa Currency. */
interface ExchangeRateProvider
{
    /** Cuántas unidades de `$to` vale una de `$from`; null si no hay tasa registrada. */
    public function rate(string $from, string $to, DateTimeInterface $on): ?float;
}
