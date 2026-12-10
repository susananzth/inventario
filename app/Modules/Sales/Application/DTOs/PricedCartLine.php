<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final readonly class PricedCartLine
{
    public function __construct(
        public string $key,
        public string $type,
        public int $id,
        public string $name,
        public string $sku,
        public float $quantity,
        public Money $unitPrice,
        public Money $lineTotal,
    ) {}
}
