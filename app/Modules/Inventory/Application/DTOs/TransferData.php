<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\DTOs;

final readonly class TransferData
{
    /**
     * @param  array<TransferItemData>  $items
     */
    public function __construct(
        public int $source_branch_id,
        public int $destination_branch_id,
        public int $user_id,
        public array $items,
    ) {}

    public static function fromArray(array $data): self
    {
        $items = [];
        foreach ($data['items'] ?? [] as $item) {
            $items[] = new TransferItemData(
                variant_id: (int) $item['variant_id'],
                batch_id: isset($item['batch_id']) ? (int) $item['batch_id'] : null,
                quantity: (float) $item['quantity'],
            );
        }

        return new self(
            source_branch_id: (int) $data['source_branch_id'],
            destination_branch_id: (int) $data['destination_branch_id'],
            user_id: (int) $data['user_id'],
            items: $items,
        );
    }
}
