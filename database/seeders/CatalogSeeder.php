<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Unidades
        $unitPz = \App\Modules\Catalog\Domain\Models\Unit::firstOrCreate(['short_name' => 'PZ'], ['name' => 'Pieza']);
        $unitKg = \App\Modules\Catalog\Domain\Models\Unit::firstOrCreate(['short_name' => 'KG'], ['name' => 'Kilogramo']);
        $unitLt = \App\Modules\Catalog\Domain\Models\Unit::firstOrCreate(['short_name' => 'LT'], ['name' => 'Litro']);

        // Categorías
        $catElectronica = \App\Modules\Catalog\Domain\Models\Category::firstOrCreate(['name' => 'Electrónica']);
        $catHogar = \App\Modules\Catalog\Domain\Models\Category::firstOrCreate(['name' => 'Hogar']);
        $catAlimentos = \App\Modules\Catalog\Domain\Models\Category::firstOrCreate(['name' => 'Alimentos']);

        // Productos
        $prodLaptop = \App\Modules\Catalog\Domain\Models\Product::firstOrCreate(
            ['name' => 'Laptop HP Pavilion'],
            ['category_id' => $catElectronica->id, 'base_unit_id' => $unitPz->id, 'description' => 'Laptop para oficina']
        );
        $prodMouse = \App\Modules\Catalog\Domain\Models\Product::firstOrCreate(
            ['name' => 'Mouse Inalámbrico Logitech'],
            ['category_id' => $catElectronica->id, 'base_unit_id' => $unitPz->id, 'description' => 'Mouse ergonómico']
        );
        $prodSilla = \App\Modules\Catalog\Domain\Models\Product::firstOrCreate(
            ['name' => 'Silla de Oficina Ergonómica'],
            ['category_id' => $catHogar->id, 'base_unit_id' => $unitPz->id, 'description' => 'Silla cómoda para trabajo']
        );

        // Variantes
        \App\Modules\Catalog\Domain\Models\Variant::firstOrCreate([
            'sku' => 'LAP-HP-001',
        ],[
            'product_id' => $prodLaptop->id,
            'qr_code' => 'QR-LAP-001',
            'cost' => \App\Shared\Domain\ValueObjects\Money::fromFloat(500.00),
            'price' => \App\Shared\Domain\ValueObjects\Money::fromFloat(750.00),
        ]);

        \App\Modules\Catalog\Domain\Models\Variant::firstOrCreate([
            'sku' => 'MOU-LOG-001',
        ],[
            'product_id' => $prodMouse->id,
            'qr_code' => 'QR-MOU-001',
            'cost' => \App\Shared\Domain\ValueObjects\Money::fromFloat(15.00),
            'price' => \App\Shared\Domain\ValueObjects\Money::fromFloat(25.00),
        ]);

        \App\Modules\Catalog\Domain\Models\Variant::firstOrCreate([
            'sku' => 'SIL-OFI-001',
        ],[
            'product_id' => $prodSilla->id,
            'qr_code' => 'QR-SIL-001',
            'cost' => \App\Shared\Domain\ValueObjects\Money::fromFloat(40.00),
            'price' => \App\Shared\Domain\ValueObjects\Money::fromFloat(80.00),
        ]);
    }
}
