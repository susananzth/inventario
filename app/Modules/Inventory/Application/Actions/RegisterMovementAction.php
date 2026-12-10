<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Actions;

use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Modules\Inventory\Domain\Events\InventoryMovementRegistered;
use App\Modules\Inventory\Domain\Models\InventoryMovement;
use Illuminate\Validation\ValidationException;

final class RegisterMovementAction
{
    public function __construct(private GetStockAction $getStockAction) {}

    public function execute(MovementData $data): InventoryMovement
    {
        if ($data->type === 'out') {
            $availableStock = $this->getStockAction->execute(
                branchId: $data->branch_id,
                variantId: $data->variant_id,
                batchId: $data->batch_id,
                status: $data->status
            );

            if ($data->quantity > $availableStock) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stock insuficiente en la sucursal origen para la variante seleccionada.',
                ]);
            }
        }

        $movement = new InventoryMovement([
            'branch_id' => $data->branch_id,
            'variant_id' => $data->variant_id,
            'batch_id' => $data->batch_id,
            'user_id' => $data->user_id,
            'type' => $data->type,
            'quantity' => $data->quantity,
            'cost' => $data->cost,
            'status' => $data->status,
            'reason' => $data->reason,
        ]);

        if ($data->reference) {
            $movement->reference()->associate($data->reference);
        }

        $movement->save();
        InventoryMovementRegistered::dispatch($movement);

        return $movement;
    }
}
