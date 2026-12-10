<?php

namespace Database\Seeders;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Identity\Domain\Models\User;
use App\Modules\Inventory\Application\Actions\RegisterMovementAction;
use App\Modules\Inventory\Application\DTOs\MovementData;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::first();
        $user = User::first();

        $variants = Variant::all();

        if (! $branch || ! $user || $variants->isEmpty()) {
            return;
        }

        $registerAction = app(RegisterMovementAction::class);

        foreach ($variants as $variant) {
            // Carga inicial (disponible)
            $registerAction->execute(new MovementData(
                branch_id: $branch->id,
                variant_id: $variant->id,
                batch_id: null,
                user_id: $user->id,
                type: 'in',
                quantity: 150.0,
                cost: clone $variant->cost,
                status: 'disponible',
                reason: 'Carga inicial de inventario',
                reference: null
            ));

            // Simular algo dañado
            $registerAction->execute(new MovementData(
                branch_id: $branch->id,
                variant_id: $variant->id,
                batch_id: null,
                user_id: $user->id,
                type: 'in',
                quantity: 5.0,
                cost: clone $variant->cost,
                status: 'danado',
                reason: 'Ajuste físico: Dañado en almacén',
                reference: null
            ));

            // Simular algo en evaluación
            $registerAction->execute(new MovementData(
                branch_id: $branch->id,
                variant_id: $variant->id,
                batch_id: null,
                user_id: $user->id,
                type: 'in',
                quantity: 2.0,
                cost: clone $variant->cost,
                status: 'en_evaluacion',
                reason: 'Devolución de cliente por verificar',
                reference: null
            ));

            // En tránsito a otra sucursal
            $registerAction->execute(new MovementData(
                branch_id: 2,
                variant_id: $variant->id,
                batch_id: null,
                user_id: $user->id,
                type: 'in',
                quantity: 12.0,
                cost: clone $variant->cost,
                status: 'en_transito',
                reason: 'Traslado desde Principal a Norte',
                reference: null
            ));
            // Cuarentena temporal
            $registerAction->execute(new MovementData(
                branch_id: $branch->id,
                variant_id: $variant->id,
                batch_id: null,
                user_id: $user->id,
                type: 'in',
                quantity: 10.0,
                cost: clone $variant->cost,
                status: 'en_evaluacion',
                reason: 'Lote en inspección sanitaria',
                reference: null
            ));

        }
    }
}
