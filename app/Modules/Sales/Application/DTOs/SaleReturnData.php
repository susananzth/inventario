<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\DTOs;

final readonly class SaleReturnData
{
    /** @param SaleReturnItemData[] $items */
    public function __construct(
        public int $sale_id,
        public int $user_id,
        public string $reason,
        public array $items,
    ) {}
}
