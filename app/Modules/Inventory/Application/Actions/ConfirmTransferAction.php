<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Actions;

use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Modules\Inventory\Domain\Models\InventoryTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ConfirmTransferAction
{
    public function __construct(
        private RegisterMovementAction $registerMovementAction
    ) {
    }

    public function execute(InventoryTransfer $transfer, int $userId): InventoryTransfer
    {
        if ($transfer->status !== 'en_transito') {
            throw ValidationException::withMessages([
                'status' => 'Solo se pueden confirmar transferencias en tránsito.'
            ]);
        }

        return DB::transaction(function () use ($transfer, $userId) {
            $transfer->update([
                'status' => 'confirmada',
                'confirmed_by' => $userId,
            ]);

            foreach ($transfer->items as $item) {
                // Remove from transit pool
                $this->registerMovementAction->execute(new MovementData(
                    branch_id: $transfer->destination_branch_id,
                    variant_id: $item->variant_id,
                    batch_id: $item->batch_id,
                    user_id: $userId,
                    type: 'out',
                    quantity: (float) $item->quantity,
                    cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0),
                    status: 'en_transito',
                    reason: 'Transferencia recibida (sale de tránsito)',
                    reference: $item
                ));

                // Add to available pool in destination
                $this->registerMovementAction->execute(new MovementData(
                    branch_id: $transfer->destination_branch_id,
                    variant_id: $item->variant_id,
                    batch_id: $item->batch_id,
                    user_id: $userId,
                    type: 'in',
                    quantity: (float) $item->quantity,
                    cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0), // Cost engine integration would apply PEPS/Avg here if transferring financial values
                    status: 'disponible',
                    reason: 'Traspaso recibido',
                    reference: $item
                ));
            }

            return $transfer;
        });
    }
}
