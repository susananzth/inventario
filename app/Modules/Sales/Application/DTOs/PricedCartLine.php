<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;

final class PricedCartLine
{
    public function __construct(
        public readonly string $key,
        public readonly string $type,
        public readonly int $id,
        public readonly string $name,
        public readonly string $sku,
        public readonly float $quantity,
        public readonly Money $unitPrice,
        public readonly Money $lineTotal,
    ) {}
}
