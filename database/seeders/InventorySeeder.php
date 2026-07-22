<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branch = \App\Modules\Company\Domain\Models\Branch::first();
        $user = \App\Modules\Identity\Domain\Models\User::first();
        
        $variants = \App\Modules\Catalog\Domain\Models\Variant::all();
        
        if (!$branch || !$user || $variants->isEmpty()) return;

        $registerAction = app(\App\Modules\Inventory\Application\Actions\RegisterMovementAction::class);
        
        foreach ($variants as $variant) {
            $registerAction->execute(new \App\Modules\Inventory\Application\DTOs\MovementData(
                branch_id: $branch->id,
                variant_id: $variant->id,
                batch_id: null,
                user_id: $user->id,
                type: 'in',
                quantity: 50.0,
                cost: $variant->cost,
                status: 'disponible',
                reason: 'Carga inicial de inventario',
                reference: null
            ));
        }
    }
}
