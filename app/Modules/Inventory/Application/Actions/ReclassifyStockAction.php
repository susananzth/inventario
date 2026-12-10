<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Actions;

use App\Modules\Inventory\Application\DTOs\MovementData;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReclassifyStockAction
{
    public function __construct(
        private RegisterMovementAction $registerMovementAction,
        private GetStockAction $getStockAction
    ) {
    }

    public function execute(int $branchId, int $variantId, float $quantity, string $newCondition, int $userId): void
    {
        if (!in_array($newCondition, ['disponible', 'danado'])) {
            throw ValidationException::withMessages([
                'newCondition' => 'Solo se puede reclasificar hacia disponible o dañado.'
            ]);
        }

        $availableInEvaluation = $this->getStockAction->execute(
            branchId: $branchId,
            variantId: $variantId,
            batchId: null,
            status: 'en_evaluacion'
        );

        if (round($quantity, 4) > round($availableInEvaluation, 4)) {
            throw ValidationException::withMessages([
                'quantity' => 'La cantidad a reclasificar excede el stock en evaluación.'
            ]);
        }

        DB::transaction(function () use ($branchId, $variantId, $quantity, $newCondition, $userId) {
            // Out from en_evaluacion
            $this->registerMovementAction->execute(new MovementData(
                branch_id: $branchId,
                variant_id: $variantId,
                batch_id: null,
                user_id: $userId,
                type: 'out',
                quantity: $quantity,
                cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0.0),
                status: 'en_evaluacion',
                reason: 'Salida por Reclasificación (Fin de evaluación)',
                reference: null
            ));

            // In to target condition
            $this->registerMovementAction->execute(new MovementData(
                branch_id: $branchId,
                variant_id: $variantId,
                batch_id: null,
                user_id: $userId,
                type: 'in',
                quantity: $quantity,
                cost: \App\Shared\Domain\ValueObjects\Money::fromFloat(0.0),
                status: $newCondition,
                reason: 'Entrada por Reclasificación',
                reference: null
            ));
        });
    }
}
