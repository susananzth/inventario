<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Listeners;

use App\Modules\Accounting\Application\Actions\CreateAccountingEntryAction;
use App\Modules\Inventory\Domain\Events\InventoryMovementRegistered;
use App\Modules\Inventory\Domain\Models\InventoryMovement;
use App\Shared\Domain\ValueObjects\Money;

final readonly class GenerateEntryFromInventoryAdjustmentListener
{
    public function __construct(private CreateAccountingEntryAction $createAction) {}

    public function handle(InventoryMovementRegistered $event): void
    {
        $mov = $event->movement;

        // Skip non-accounting adjusting movements (like in-transit or simple evaluations)
        // We only care about cost recognition for Sales ("out" to customer) or pure Shrinkage (merma)
        // This is a simplified logic.
        if (! in_array($mov->reason, ['merma', 'venta'])) {
            return;
        }

        $totalCostFloat = $mov->quantity * $mov->cost->toFloat();
        $totalCost = Money::fromFloat($totalCostFloat, $mov->cost->currency);

        if ($totalCost->amount <= 0) {
            return;
        }

        $debits = [];
        $credits = [];

        if ($mov->type === 'out') {
            // Salida
            if ($mov->reason === 'venta') {
                $debits[] = ['account' => '691', 'amount' => $totalCost]; // Costo de Ventas
            } else {
                $debits[] = ['account' => '659', 'amount' => $totalCost]; // Merma
            }
            $credits[] = ['account' => '201', 'amount' => $totalCost]; // Mercaderías
        } else {
            // Ingreso por ajuste o devolucion
            $debits[] = ['account' => '201', 'amount' => $totalCost]; // Mercaderías
            $credits[] = ['account' => '691', 'amount' => $totalCost]; // Revert costo venta (simplificado)
        }

        $this->createAction->execute(
            branchId: $mov->branch_id,
            referenceType: InventoryMovement::class,
            referenceId: $mov->id,
            description: 'Ajuste/Costo Inventario: '.$mov->reason,
            date: $mov->created_at->toDateString(),
            debits: $debits,
            credits: $credits
        );
    }
}
