<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObjects;

use InvalidArgumentException;

final class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly string $currency
    ) {
        if (trim($this->currency) === '') {
            throw new InvalidArgumentException('Currency must be provided.');
        }
    }

    public static function of(int $amount, string $currency = 'PEN'): self
    {
        return new self($amount, $currency);
    }

    /**
     * Helper to create from float (e.g. 10.50 -> 1050)
     */
    public static function fromFloat(float $amount, string $currency = 'PEN'): self
    {
        // Round to avoid float precision issues during casting
        return new self((int) round($amount * 100), $currency);
    }

    /**
     * Converts to float (e.g. 1050 -> 10.50)
     */
    public function toFloat(): float
    {
        return $this->amount / 100;
    }

    public function add(Money $other): self
    {
        $this->ensureSameCurrency($other);
        return new self($this->amount + $other->amount, $this->currency);
    }

    public function subtract(Money $other): self
    {
        $this->ensureSameCurrency($other);
        return new self($this->amount - $other->amount, $this->currency);
    }

    public function multiply(float $multiplier): self
    {
        return new self((int) round($this->amount * $multiplier), $this->currency);
    }

    public function isSameCurrency(Money $other): bool
    {
        return $this->currency === $other->currency;
    }

    private function ensureSameCurrency(Money $other): void
    {
        if (!$this->isSameCurrency($other)) {
            throw new InvalidArgumentException("Currency mismatch: {$this->currency} != {$other->currency}");
        }
    }

    public function format(): string
    {
        return $this->currency . ' ' . number_format($this->toFloat(), 2);
    }
}
