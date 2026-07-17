<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\DTOs;

final class TransferItemData
{
    public function __construct(
        public readonly int $variant_id,
        public readonly ?int $batch_id,
        public readonly float $quantity,
    ) {
    }
}
