<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Application\DTOs\ProductData;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Support\Facades\DB;

final class UpdateProductAction
{
    public function execute(Product $product, ProductData $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $product->update([
                'name' => $data->name,
                'description' => $data->description,
                'brand' => $data->brand,
                'category_id' => $data->category_id,
                'base_unit_id' => $data->base_unit_id,
            ]);

            // Sync Product Units (Alternate units with conversion factor)
            $product->productUnits()->delete();
            foreach ($data->product_units as $unitData) {
                $product->productUnits()->create([
                    'unit_id' => $unitData['unit_id'],
                    'conversion_factor' => $unitData['conversion_factor'],
                ]);
            }

            // Notice: We don't update variants here directly. We will provide dedicated
            // actions/interfaces to add, edit or remove variants from a product to avoid complex nested synching logic.

            return $product;
        });
    }
}
