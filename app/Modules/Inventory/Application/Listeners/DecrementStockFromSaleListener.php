<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Listeners;

use App\Modules\Inventory\Application\Actions\RegisterMovementAction;
use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Modules\Sales\Domain\Events\SaleCreated;
use Illuminate\Contracts\Queue\ShouldQueue; // Note: Queued explicitly for async decouple but for MVP we run sync if desired. Let's run Sync.

final class DecrementStockFromSaleListener
{
    public function __construct(private RegisterMovementAction $registerMovementAction)
    {
    }

    public function handle(SaleCreated $event): void
    {
        $sale = $event->sale;

        foreach ($sale->items as $item) {
            if ($item->combo_id) {
                $combo = \App\Modules\Promotions\Domain\Models\Combo::with('items')->find($item->combo_id);
                if ($combo) {
                    foreach ($combo->items as $comboItem) {
                        $this->registerMovementAction->execute(new MovementData(
                            branch_id: $sale->branch_id,
                            variant_id: $comboItem->variant_id,
                            batch_id: null,
                            user_id: $sale->user_id,
                            type: 'out',
                            quantity: (float) ($item->quantity * $comboItem->quantity),
                            cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0.0),
                            status: 'disponible',
                            reason: "Venta Combo N° {$sale->id}",
                            reference: $item
                        ));
                    }
                }
            } else {
                $this->registerMovementAction->execute(new MovementData(
                    branch_id: $sale->branch_id,
                    variant_id: $item->variant_id,
                    batch_id: null, 
                    user_id: $sale->user_id,
                    type: 'out',
                    quantity: (float) $item->quantity, 
                    cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0.0), 
                    status: 'disponible',
                    reason: "Venta N° {$sale->id}",
                    reference: $item
                ));
            }
        }
    }
}
