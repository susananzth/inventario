<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Carga productos de ejemplo según el rubro para que un negocio nuevo pueda probar el POS
 * sin escribir el catálogo a mano. Es repetible: no duplica lo que ya existe.
 */
final class LoadSampleCatalogAction
{
    /** @var array<string, array{label: string, items: list<array{0: string, 1: string, 2: float, 3: float}>}> */
    public const array RUBROS = [
        'bodega' => [
            'label' => 'Bodega',
            'items' => [
                ['Abarrotes', 'Arroz 1 kg', 3.80, 4.80],
                ['Abarrotes', 'Azúcar 1 kg', 3.20, 4.20],
                ['Abarrotes', 'Aceite 1 L', 7.50, 9.50],
                ['Bebidas', 'Gaseosa 500 ml', 1.60, 2.50],
                ['Bebidas', 'Agua 625 ml', 0.90, 1.50],
                ['Lácteos', 'Leche evaporada', 3.10, 4.00],
                ['Limpieza', 'Detergente 500 g', 4.50, 6.00],
            ],
        ],
        'ferreteria' => [
            'label' => 'Ferretería',
            'items' => [
                ['Herramientas', 'Martillo', 18.00, 28.00],
                ['Herramientas', 'Destornillador plano', 6.00, 10.00],
                ['Herramientas', 'Alicate universal', 14.00, 22.00],
                ['Fijaciones', 'Clavos 2" (kg)', 6.50, 9.50],
                ['Fijaciones', 'Tornillos caja x100', 8.00, 12.00],
                ['Pinturas', 'Pintura látex 1 gal', 38.00, 52.00],
                ['Electricidad', 'Cinta aislante', 2.50, 4.50],
            ],
        ],
        'libreria' => [
            'label' => 'Librería',
            'items' => [
                ['Cuadernos', 'Cuaderno A4 100 hojas', 4.00, 6.50],
                ['Cuadernos', 'Block de notas', 2.00, 3.50],
                ['Escritura', 'Lapicero azul', 0.60, 1.20],
                ['Escritura', 'Lápiz HB', 0.40, 0.90],
                ['Papelería', 'Resma de papel A4', 15.00, 20.00],
                ['Papelería', 'Folder manila', 0.50, 1.00],
                ['Útiles', 'Tijera escolar', 2.50, 4.50],
            ],
        ],
    ];

    /** @return int Cantidad de productos nuevos. */
    public function execute(string $rubro): int
    {
        $plan = self::RUBROS[$rubro] ?? throw new InvalidArgumentException("Rubro desconocido: {$rubro}");

        return DB::transaction(function () use ($rubro, $plan): int {
            $unit = Unit::firstOrCreate(['short_name' => 'und'], ['name' => 'Unidad']);
            $created = 0;

            foreach ($plan['items'] as $i => [$categoryName, $name, $cost, $price]) {
                $category = Category::firstOrCreate(['name' => $categoryName]);
                $product = Product::firstOrCreate(
                    ['name' => $name, 'category_id' => $category->id],
                    ['base_unit_id' => $unit->id],
                );

                if (! $product->wasRecentlyCreated) {
                    continue;
                }

                $sku = strtoupper(substr($rubro, 0, 3)).'-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
                Variant::create([
                    'product_id' => $product->id,
                    'sku' => $sku.'-'.$product->id,
                    'qr_code' => 'QR-'.$sku.'-'.$product->id,
                    'cost' => Money::fromFloat($cost),
                    'price' => Money::fromFloat($price),
                ]);
                $created++;
            }

            return $created;
        });
    }
}
