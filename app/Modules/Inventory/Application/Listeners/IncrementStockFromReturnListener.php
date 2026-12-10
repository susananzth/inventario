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
            $saleItem = $returnItem->saleItem;
            
            // Si es un combo, se devuelve proporcionalmente
            if ($saleItem->combo_id) {
                // Recuperar sub-variantes
                $combo = \App\Modules\Promotions\Domain\Models\Combo::with('items')->find($saleItem->combo_id);
                if ($combo) {
                    foreach ($combo->items as $comboItem) {
                        $this->registerMovementAction->execute(new MovementData(
                            branch_id: $branchId,
                            variant_id: $comboItem->variant_id,
                            batch_id: null,
                            user_id: $saleReturn->user_id,
                            type: 'in',
                            quantity: (float) ($returnItem->quantity * $comboItem->quantity),
                            cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0.0),
                            status: $returnItem->inventory_condition,
                            reason: "Devolución Combo (Venta N° {$saleReturn->sale_id})",
                            reference: $returnItem
                        ));
                    }
                }
            } else {
                // Variantes individuales
                $this->registerMovementAction->execute(new MovementData(
                    branch_id: $branchId,
                    variant_id: $saleItem->variant_id,
                    batch_id: null,
                    user_id: $saleReturn->user_id,
                    type: 'in',
                    quantity: (float) $returnItem->quantity,
                    cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0.0),
                    status: $returnItem->inventory_condition,
                    reason: "Devolución en Venta N° {$saleReturn->sale_id} - Motivo: {$saleReturn->reason}",
                    reference: $returnItem
                ));
            }
        }
    }
}
