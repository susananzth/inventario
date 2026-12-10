<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductUnit;
use App\Modules\Catalog\Domain\Models\Unit;
use Illuminate\Validation\ValidationException;

final class DeleteUnitAction
{
    public function execute(Unit $unit): void
    {
        // Business rule: Cannot delete a unit if it is being used as a base unit or a conversion unit
        if (Product::where('base_unit_id', $unit->id)->exists()) {
            throw ValidationException::withMessages([
                'unit' => 'No se puede eliminar la unidad porque está en uso como unidad base de un producto.',
            ]);
        }

        if (ProductUnit::where('unit_id', $unit->id)->exists()) {
            throw ValidationException::withMessages([
                'unit' => 'No se puede eliminar la unidad porque está referenciada en conversiones de productos.',
            ]);
        }

        $unit->delete();
    }
}
