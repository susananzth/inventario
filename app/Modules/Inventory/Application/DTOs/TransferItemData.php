<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\DTOs;

final readonly class TransferItemData
{
    public function __construct(
        public int $variant_id,
        public ?int $batch_id,
        public float $quantity,
    ) {}
}
