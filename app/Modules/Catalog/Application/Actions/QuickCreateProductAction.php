<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Alta mínima de un producto con una variante (nombre y precio), pensada para el mostrador. */
final class QuickCreateProductAction
{
    public function execute(string $name, float $price, ?string $barcode = null, ?string $categoryName = null, float $cost = 0.0, ?string $sku = null): Variant
    {
        return DB::transaction(function () use ($name, $price, $barcode, $categoryName, $cost, $sku): Variant {
            $category = Category::firstOrCreate(['name' => trim((string) $categoryName) !== '' ? trim((string) $categoryName) : 'General']);
            $unit = Unit::firstOrCreate(['short_name' => 'und'], ['name' => 'Unidad']);

            $product = Product::create([
                'name' => trim($name),
                'category_id' => $category->id,
                'base_unit_id' => $unit->id,
            ]);

            $sku = $sku !== null && $sku !== '' ? $sku : 'P-'.Str::upper(Str::random(6));

            return Variant::create([
                'product_id' => $product->id,
                'sku' => $sku,
                'qr_code' => 'QR-'.$sku,
                'barcode' => $barcode !== null && $barcode !== '' ? $barcode : null,
                'cost' => Money::fromFloat($cost),
                'price' => Money::fromFloat($price),
            ]);
        });
    }
}
