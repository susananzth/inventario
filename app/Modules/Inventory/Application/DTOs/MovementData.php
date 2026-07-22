<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\DTOs;

use Illuminate\Database\Eloquent\Model;

final class MovementData
{
    /**
     * @param string $type "in" or "out"
     * @param string $status "disponible", "danado", "en_transito"
     */
    public function __construct(
        public readonly int $branch_id,
        public readonly int $variant_id,
        public readonly ?int $batch_id,
        public readonly int $user_id,
        public readonly string $type,
        public readonly float $quantity,
        public readonly ?\App\Shared\Domain\ValueObjects\Money $cost,
        public readonly string $status,
        public readonly string $reason,
        public readonly ?Model $reference = null
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            branch_id: (int) $data['branch_id'],
            variant_id: (int) $data['variant_id'],
            batch_id: isset($data['batch_id']) ? (int) $data['batch_id'] : null,
            user_id: (int) $data['user_id'],
            type: $data['type'],
            quantity: (float) $data['quantity'],
            cost: isset($data['cost']) && $data['cost'] instanceof \App\Shared\Domain\ValueObjects\Money 
                ? $data['cost'] 
                : \App\Shared\Domain\ValueObjects\Money::fromFloat((float) ($data['cost'] ?? 0), 'PEN'),
            status: $data['status'] ?? 'disponible',
            reason: $data['reason'],
            reference: $data['reference'] ?? null,
        );
    }
}
