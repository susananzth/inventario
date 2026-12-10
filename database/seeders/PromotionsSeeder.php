<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PromotionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Promocion Black Friday
        \App\Modules\Promotions\Domain\Models\Promotion::updateOrCreate([
            'name' => 'Descuento Black Friday (Todo 10%)'
        ],[
            'discount_type' => 'percent',
            'discount_percentage' => 10,
            'start_date' => now()->subDays(1),
            'end_date' => now()->addDays(30),
            'is_stackable' => false,
            'is_active' => true,
        ]);

        // Cupon Descuento
        \App\Modules\Promotions\Domain\Models\Coupon::updateOrCreate([
            'code' => 'BIENVENIDA20'
        ],[
            'discount_type' => 'fixed',
            'discount_amount' => \App\Shared\Domain\ValueObjects\Money::fromFloat(20.00),
            'max_uses' => 100,
            'is_active' => true,
        ]);

        // Combo Emprendedor (Laptop + Mouse)
        $laptop = \App\Modules\Catalog\Domain\Models\Variant::where('sku', 'LAP-HP-001')->first();
        $mouse = \App\Modules\Catalog\Domain\Models\Variant::where('sku', 'MOU-LOG-001')->first();

        if ($laptop && $mouse) {
            $combo = \App\Modules\Promotions\Domain\Models\Combo::firstOrCreate([
                'sku' => 'CMB-EMP-001'
            ],[
                'name' => 'Combo Emprendedor',
                'price' => \App\Shared\Domain\ValueObjects\Money::fromFloat(700.00),
                'is_active' => true
            ]);

            \App\Modules\Promotions\Domain\Models\ComboItem::firstOrCreate([
                'combo_id' => $combo->id,
                'variant_id' => $laptop->id,
            ],['quantity' => 1]);

            \App\Modules\Promotions\Domain\Models\ComboItem::firstOrCreate([
                'combo_id' => $combo->id,
                'variant_id' => $mouse->id,
            ],['quantity' => 1]);
        }
    }
}
