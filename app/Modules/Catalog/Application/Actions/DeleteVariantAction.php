<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Domain\Models\Variant;
use Illuminate\Validation\ValidationException;

final class DeleteVariantAction
{
    public function execute(Variant $variant): void
    {
        $product = $variant->product;
        
        if ($product->variants()->count() <= 1) {
            throw ValidationException::withMessages([
                'variant' => 'No se puede eliminar la variante porque un producto debe tener al menos una variante.'
            ]);
        }

        $variant->delete();
    }
}
