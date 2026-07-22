<?php

declare(strict_types=1);

namespace App\Modules\Currency\Application\Actions;

use App\Modules\Currency\Domain\Models\Currency;
use App\Modules\Currency\Domain\Models\ExchangeRate;
use App\Shared\Domain\ValueObjects\Money;
use InvalidArgumentException;

final class ConvertCurrencyAction
{
    public function execute(string $fromCurrencyCode, string $toCurrencyCode, float $amountValue): array
    {
        if ($fromCurrencyCode === $toCurrencyCode) {
            return [
                'amount' => Money::fromFloat($amountValue, $toCurrencyCode),
                'rate' => 1.0
            ];
        }

        $rateRecord = ExchangeRate::where('from_currency', $fromCurrencyCode)
            ->where('to_currency', $toCurrencyCode)
            ->where('effective_date', '<=', now())
            ->orderBy('effective_date', 'desc')
            ->first();

        // Si no hay tasa directa, buscamos la inversa
        if (!$rateRecord) {
            $inverseRate = ExchangeRate::where('from_currency', $toCurrencyCode)
                ->where('to_currency', $fromCurrencyCode)
                ->where('effective_date', '<=', now())
                ->orderBy('effective_date', 'desc')
                ->first();

            if ($inverseRate) {
                $multiplier = clone $inverseRate;
                $multiplier->rate = 1 / (float) $inverseRate->rate;
                $rateRecord = $multiplier;
            }
        }

        if (!$rateRecord) {
            throw new InvalidArgumentException("No hay tipo de cambio configurable para $fromCurrencyCode a $toCurrencyCode");
        }

        $rate = (float) $rateRecord->rate;
        $convertedValue = $amountValue * $rate;
        
        return [
            'amount' => Money::fromFloat($convertedValue, $toCurrencyCode),
            'rate' => $rate
        ];
    }
}
