<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\DTOs;

use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Database\Eloquent\Model;

final readonly class MovementData
{
    /**
     * @param  string  $type  "in" or "out"
     * @param  string  $status  "disponible", "danado", "en_transito"
     */
    public function __construct(
        public int $branch_id,
        public int $variant_id,
        public ?int $batch_id,
        public int $user_id,
        public string $type,
        public float $quantity,
        public ?Money $cost,
        public string $status,
        public string $reason,
        public ?Model $reference = null,
        /** Las ventas pueden dejar el stock en negativo si la empresa lo permite; los ajustes manuales nunca. */
        public bool $allowNegative = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            branch_id: (int) $data['branch_id'],
            variant_id: (int) $data['variant_id'],
            batch_id: isset($data['batch_id']) ? (int) $data['batch_id'] : null,
            user_id: (int) $data['user_id'],
            type: $data['type'],
            quantity: (float) $data['quantity'],
            cost: isset($data['cost']) && $data['cost'] instanceof Money
                ? $data['cost']
                : Money::fromFloat((float) ($data['cost'] ?? 0), 'PEN'),
            status: $data['status'] ?? 'disponible',
            reason: $data['reason'],
            reference: $data['reference'] ?? null,
        );
    }
}
