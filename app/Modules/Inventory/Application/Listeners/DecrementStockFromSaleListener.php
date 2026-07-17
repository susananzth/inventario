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
            $this->registerMovementAction->execute(new MovementData(
                branch_id: $sale->branch_id,
                variant_id: $item->variant_id,
                batch_id: null, // Basic MVP: PEPS batch deduction happens inside Inventory engine if configured. Here we send null.
                user_id: $sale->user_id,
                type: 'out',
                quantity: (float) $item->quantity, // Ensure cast as action requires float
                cost: 0.0, // Should use PEPS/Average cost logic depending on config inside action. 
                status: 'disponible',
                reason: "Venta N° {$sale->id}",
                reference: $item
            ));
        }
    }
}
