<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Actions;

use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Modules\Inventory\Domain\Events\InventoryMovementRegistered;
use App\Modules\Inventory\Domain\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class RegisterMovementAction
{
    public function __construct(private GetStockAction $getStockAction) {}

    public function execute(MovementData $data): InventoryMovement
    {
        return DB::transaction(fn () => $this->register($data));
    }

    private function register(MovementData $data): InventoryMovement
    {
        // Serializa los movimientos de una misma variante: dos ventas simultáneas
        // no pueden leer el mismo stock y descontarlo las dos.
        DB::table('variants')->where('id', $data->variant_id)->lockForUpdate()->value('id');

        if ($data->type === 'out' && ! $data->allowNegative) {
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
        event(new InventoryMovementRegistered($movement));

        return $movement;
    }
}
