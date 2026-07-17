<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final class SaleReturnData
{
    /** @param SaleReturnItemData[] $items */
    public function __construct(
        public readonly int $sale_id,
        public readonly int $user_id,
        public readonly string $reason,
        public readonly array $items,
    ) {
    }
}
