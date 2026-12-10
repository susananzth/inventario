<?php

namespace Database\Seeders;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Promotions\Domain\Models\Combo;
use App\Modules\Promotions\Domain\Models\ComboItem;
use App\Modules\Promotions\Domain\Models\Coupon;
use App\Modules\Promotions\Domain\Models\Promotion;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Database\Seeder;

class PromotionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Promocion Black Friday
        Promotion::updateOrCreate([
            'name' => 'Descuento Black Friday (Todo 10%)',
        ], [
            'discount_type' => 'percent',
            'discount_percentage' => 10,
            'start_date' => now()->subDays(1),
            'end_date' => now()->addDays(30),
            'is_stackable' => false,
            'is_active' => true,
        ]);

        // Cupon Descuento
        Coupon::updateOrCreate([
            'code' => 'BIENVENIDA20',
        ], [
            'discount_type' => 'fixed',
            'discount_amount' => Money::fromFloat(20.00),
            'max_uses' => 100,
            'is_active' => true,
        ]);

        // Combo Emprendedor (Laptop + Mouse)
        $laptop = Variant::where('sku', 'LAP-HP-001')->first();
        $mouse = Variant::where('sku', 'MOU-LOG-001')->first();

        if ($laptop && $mouse) {
            $combo = Combo::firstOrCreate([
                'sku' => 'CMB-EMP-001',
            ], [
                'name' => 'Combo Emprendedor',
                'price' => Money::fromFloat(700.00),
                'is_active' => true,
            ]);

            ComboItem::firstOrCreate([
                'combo_id' => $combo->id,
                'variant_id' => $laptop->id,
            ], ['quantity' => 1]);

            ComboItem::firstOrCreate([
                'combo_id' => $combo->id,
                'variant_id' => $mouse->id,
            ], ['quantity' => 1]);
        }
    }
}
