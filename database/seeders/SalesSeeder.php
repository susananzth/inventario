<?php

namespace Database\Seeders;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Identity\Domain\Models\User;
use App\Modules\Promotions\Domain\Models\Combo;
use App\Modules\Sales\Application\Actions\CreateSaleAction;
use App\Modules\Sales\Application\Actions\OpenRegisterAction;
use App\Modules\Sales\Application\DTOs\SaleData;
use App\Modules\Sales\Application\DTOs\SaleItemData;
use App\Modules\Sales\Application\DTOs\SalePaymentData;
use App\Modules\Sales\Domain\Models\CashRegister;
use App\Modules\Sales\Domain\Models\CashRegisterSession;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Database\Seeder;

class SalesSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::first();
        $user = User::first();
        if (! $branch || ! $user) {
            return;
        }

        $cajaPrincipal = CashRegister::firstOrCreate(['branch_id' => $branch->id, 'name' => 'Caja Principal (Efectivo y Tarjeta)']);
        CashRegister::firstOrCreate(['branch_id' => $branch->id, 'name' => 'Caja Secundaria (Solo Efectivo)']);

        $variants = Variant::all();
        if ($variants->isEmpty()) {
            return;
        }

        $combos = Combo::all();

        $openAction = resolve(OpenRegisterAction::class);
        try {
            $session = $openAction->execute($cajaPrincipal, $user->id, 100.0);
        } catch (\Exception) {
            $session = CashRegisterSession::where('cash_register_id', $cajaPrincipal->id)->whereNull('closed_at')->first();
        }
        if (! $session) {
            return;
        }

        $saleAction = resolve(CreateSaleAction::class);

        for ($i = 0; $i < 20; $i++) {
            $numItems = random_int(1, 4);
            $items = [];
            $subtotalCalc = 0;

            // Maybe add a combo (30% chance)
            if (random_int(1, 10) > 7 && $combos->isNotEmpty()) {
                $c = $combos->random();
                $itemSubtotal = clone $c->price;
                $items[] = new SaleItemData(
                    variant_id: null,
                    quantity: 1,
                    unit_price: clone $c->price,
                    subtotal: $itemSubtotal,
                    combo_id: $c->id
                );
                $subtotalCalc += $itemSubtotal->toFloat();
            }

            for ($j = 0; $j < $numItems; $j++) {
                $v = $variants->random();
                $qty = (float) random_int(1, 4);
                $itemSubtotal = Money::fromFloat($v->price->toFloat() * $qty);

                $items[] = new SaleItemData(
                    variant_id: $v->id,
                    quantity: $qty,
                    unit_price: clone $v->price,
                    subtotal: $itemSubtotal
                );

                $subtotalCalc += $itemSubtotal->toFloat();
            }

            // Mock discounts (coupon or general promo)
            $discountCalc = 0;
            if (random_int(1, 10) > 7) {
                // 10% discount
                $discountCalc = $subtotalCalc * 0.10;
                $subtotalCalc -= $discountCalc;
            }

            $taxCalc = $subtotalCalc * 0.18;
            $totalCalc = $subtotalCalc + $taxCalc;

            $subMoney = Money::fromFloat($subtotalCalc);
            $discountMoney = Money::fromFloat($discountCalc);
            $taxMoney = Money::fromFloat($taxCalc);
            $totMoney = Money::fromFloat($totalCalc);

            $payments = [];
            $condition = random_int(1, 10) > 3 ? 'contado' : 'credito';
            if ($condition === 'contado') {
                $payments[] = new SalePaymentData(
                    payment_method: random_int(1, 10) > 5 ? 'efectivo' : 'tarjeta',
                    amount: clone $totMoney,
                );
            }

            try {
                $saleAction->execute(new SaleData(
                    branch_id: $branch->id,
                    cash_register_session_id: $session->id,
                    user_id: $user->id,
                    customer_id: null,
                    subtotal: $subMoney,
                    discount: $discountMoney,
                    tax_amount: $taxMoney,
                    total: $totMoney,
                    payment_condition: $condition,
                    items: $items,
                    payments: $payments
                ));
            } catch (\Exception) {
            }
        }
    }
}
