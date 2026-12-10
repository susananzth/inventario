<?php

namespace Database\Seeders;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Unidades
        $unitPz = Unit::firstOrCreate(['short_name' => 'PZ'], ['name' => 'Pieza']);
        $unitKg = Unit::firstOrCreate(['short_name' => 'KG'], ['name' => 'Kilogramo']);
        $unitLt = Unit::firstOrCreate(['short_name' => 'LT'], ['name' => 'Litro']);

        // Categorías
        $catElectronica = Category::firstOrCreate(['name' => 'Electrónica']);
        $catHogar = Category::firstOrCreate(['name' => 'Hogar']);
        $catAlimentos = Category::firstOrCreate(['name' => 'Alimentos']);

        // Productos
        $prodLaptop = Product::firstOrCreate(
            ['name' => 'Laptop HP Pavilion'],
            ['category_id' => $catElectronica->id, 'base_unit_id' => $unitPz->id, 'description' => 'Laptop para oficina']
        );
        $prodMouse = Product::firstOrCreate(
            ['name' => 'Mouse Inalámbrico Logitech'],
            ['category_id' => $catElectronica->id, 'base_unit_id' => $unitPz->id, 'description' => 'Mouse ergonómico']
        );
        $prodSilla = Product::firstOrCreate(
            ['name' => 'Silla de Oficina Ergonómica'],
            ['category_id' => $catHogar->id, 'base_unit_id' => $unitPz->id, 'description' => 'Silla cómoda para trabajo']
        );

        // Variantes
        Variant::firstOrCreate([
            'sku' => 'LAP-HP-001',
        ], [
            'product_id' => $prodLaptop->id,
            'qr_code' => 'QR-LAP-001',
            'cost' => Money::fromFloat(500.00),
            'price' => Money::fromFloat(750.00),
        ]);

        Variant::firstOrCreate([
            'sku' => 'MOU-LOG-001',
        ], [
            'product_id' => $prodMouse->id,
            'qr_code' => 'QR-MOU-001',
            'cost' => Money::fromFloat(15.00),
            'price' => Money::fromFloat(25.00),
        ]);

        Variant::firstOrCreate([
            'sku' => 'SIL-OFI-001',
        ], [
            'product_id' => $prodSilla->id,
            'qr_code' => 'QR-SIL-001',
            'cost' => Money::fromFloat(40.00),
            'price' => Money::fromFloat(80.00),
        ]);
    }
}
