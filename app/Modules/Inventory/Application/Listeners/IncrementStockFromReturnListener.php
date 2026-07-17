<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Listeners;

use App\Modules\Inventory\Application\Actions\RegisterMovementAction;
use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Modules\Sales\Domain\Events\SaleReturned;

final class IncrementStockFromReturnListener
{
    public function __construct(private RegisterMovementAction $registerMovementAction)
    {
    }

    public function handle(SaleReturned $event): void
    {
        $saleReturn = $event->saleReturn;
        $branchId = $saleReturn->sale->branch_id;

        foreach ($saleReturn->items as $returnItem) {
            $this->registerMovementAction->execute(new MovementData(
                branch_id: $branchId,
                variant_id: $returnItem->saleItem->variant_id,
                batch_id: null,
                user_id: $saleReturn->user_id,
                type: 'in', // Returning is entering stock back
                quantity: (float) $returnItem->quantity,
                cost: 0.0, // Reverted at 0 or original cost if stored
                status: $returnItem->inventory_condition, // disponible, danado, o en_evaluacion
                reason: "Devolución en Venta N° {$saleReturn->sale_id} - Motivo: {$saleReturn->reason}",
                reference: $returnItem
            ));
        }
    }
}
