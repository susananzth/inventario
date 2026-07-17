<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Application\DTOs\ProductData;
use App\Modules\Catalog\Application\DTOs\VariantData;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Support\Facades\DB;

final class CreateProductAction
{
    public function __construct(private CreateVariantAction $createVariantAction)
    {
    }

    public function execute(ProductData $data): Product
    {
        return DB::transaction(function () use ($data) {
            $product = Product::create([
                'name' => $data->name,
                'description' => $data->description,
                'brand' => $data->brand,
                'category_id' => $data->category_id,
                'base_unit_id' => $data->base_unit_id,
            ]);

            // Sync Product Units (Alternate units with conversion factor)
            foreach ($data->product_units as $unitData) {
                $product->productUnits()->create([
                    'unit_id' => $unitData['unit_id'],
                    'conversion_factor' => $unitData['conversion_factor'],
                ]);
            }

            // Implicit Variant Business Rule: Every product must have at least one variant.
            // If no variants provided, create an implicit one.
            if (empty($data->variants)) {
                $implicitVariantData = new VariantData(
                    sku: null,
                    barcode: null,
                    attributes: null
                );
                $this->createVariantAction->execute($product, $implicitVariantData);
            } else {
                foreach ($data->variants as $variantData) {
                    $this->createVariantAction->execute($product, $variantData);
                }
            }

            return $product;
        });
    }
}
