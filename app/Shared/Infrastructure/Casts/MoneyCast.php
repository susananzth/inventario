<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Casts;

use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

final class MoneyCast implements CastsAttributes
{
    public function __construct(
        protected string $amountField,
        protected string $currencyField
    ) {
    }

    /**
     * @param Model $model
     * @param string $key
     * @param mixed $value
     * @param array $attributes
     * @return Money|null
     */
    public function get($model, string $key, $value, array $attributes): ?Money
    {
        if (!isset($attributes[$this->amountField]) || !isset($attributes[$this->currencyField])) {
            return null;
        }

        return new Money(
            (int) $attributes[$this->amountField],
            $attributes[$this->currencyField]
        );
    }

    /**
     * @param Model $model
     * @param string $key
     * @param mixed $value
     * @param array $attributes
     * @return array
     */
    public function set($model, string $key, $value, array $attributes): array
    {
        if ($value === null) {
            return [
                $this->amountField => null,
                $this->currencyField => null,
            ];
        }

        if (!$value instanceof Money) {
            throw new \InvalidArgumentException('The given value is not a Money instance.');
        }

        return [
            $this->amountField => $value->amount,
            $this->currencyField => $value->currency,
        ];
    }
}
