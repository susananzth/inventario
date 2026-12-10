<?php

declare(strict_types=1);

namespace App\Modules\Currency\Infrastructure;

use App\Modules\Currency\Domain\Models\ExchangeRate;
use App\Shared\Application\Contracts\ExchangeRateProvider;
use DateTimeInterface;

final class EloquentExchangeRateProvider implements ExchangeRateProvider
{
    public function rate(string $from, string $to, DateTimeInterface $on): ?float
    {
        if ($from === $to) {
            return 1.0;
        }

        $latest = fn (string $a, string $b) => ExchangeRate::query()
            ->where('from_currency', $a)->where('to_currency', $b)
            ->where('effective_date', '<=', $on->format('Y-m-d H:i:s'))
            ->latest('effective_date')->value('rate');

        $direct = $latest($from, $to);
        if ($direct !== null && (float) $direct > 0) {
            return (float) $direct;
        }

        $inverse = $latest($to, $from);

        return $inverse !== null && (float) $inverse > 0 ? 1 / (float) $inverse : null;
    }
}
