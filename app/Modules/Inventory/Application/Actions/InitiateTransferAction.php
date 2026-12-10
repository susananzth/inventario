<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Actions;

use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Modules\Inventory\Application\DTOs\TransferData;
use App\Modules\Inventory\Domain\Models\InventoryTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InitiateTransferAction
{
    public function __construct(
        private RegisterMovementAction $registerMovementAction
    ) {
    }

    public function execute(TransferData $data): InventoryTransfer
    {
        if ($data->source_branch_id === $data->destination_branch_id) {
            throw ValidationException::withMessages([
                'destination_branch_id' => 'La sucursal origen y destino no pueden ser la misma.'
            ]);
        }

        return DB::transaction(function () use ($data) {
            $transfer = InventoryTransfer::create([
                'source_branch_id' => $data->source_branch_id,
                'destination_branch_id' => $data->destination_branch_id,
                'created_by' => $data->user_id,
                'status' => 'en_transito',
            ]);

            foreach ($data->items as $item) {
                // Register transfer item mapping
                $transferItem = $transfer->items()->create([
                    'variant_id' => $item->variant_id,
                    'batch_id' => $item->batch_id,
                    'quantity' => $item->quantity,
                ]);

                // Register an OUT movement in the physical source (Available stock)
                $this->registerMovementAction->execute(new MovementData(
                    branch_id: $data->source_branch_id,
                    variant_id: $item->variant_id,
                    batch_id: $item->batch_id,
                    user_id: $data->user_id,
                    type: 'out',
                    quantity: $item->quantity,
                    cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0.0), // Cost recalculation deferred to Kardex specific cost/valuation engine or fetched from avg
                    status: 'disponible',
                    reason: 'Transferencia despachada a sucursal destino',
                    reference: $transferItem
                ));

                // Register an IN movement in transit pool for the source branch technically
                // The architecture places "en_transito" so that it's taken out from the sales pool.
                $this->registerMovementAction->execute(new MovementData(
                    branch_id: $data->destination_branch_id, // We consider transit physically belonging to dest branch waiting pool, or source depending on risk
                    variant_id: $item->variant_id,
                    batch_id: $item->batch_id,
                    user_id: $data->user_id,
                    type: 'in',
                    quantity: $item->quantity,
                    cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0.0),
                    status: 'en_transito',
                    reason: 'Transferencia en camino',
                    reference: $transferItem
                ));
            }

            return $transfer;
        });
    }
}
