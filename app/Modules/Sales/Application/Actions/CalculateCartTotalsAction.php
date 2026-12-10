<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Promotions\Domain\Models\Coupon;
use App\Modules\Promotions\Domain\Models\Promotion;
use App\Modules\Sales\Application\DTOs\CartCalculationRequest;
use App\Modules\Sales\Application\DTOs\CartCalculationResult;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CalculateCartTotalsAction
{
    public function execute(
        CartCalculationRequest $request,
        float $taxRate = 0.0,
        bool $pricesIncludeTax = false,
        string $baseCurrency = 'PEN',
    ): CartCalculationResult {

        // 1. Calculate Base Price
        $baseSubtotal = Money::of(0, $baseCurrency);
        foreach ($request->items as $item) {
            $baseSubtotal = $baseSubtotal->add($item->unitPrice->multiply($item->quantity));
        }

        // 2. Apply Auto Promotions
        $now = now();
        $activePromos = Promotion::where('is_active', true)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->get();

        $stackableDiscount = Money::of(0, $baseCurrency);
        $bestNonStackableDiscount = Money::of(0, $baseCurrency);

        foreach ($activePromos as $promo) {
            $conditionMinCart = (float) ($promo->conditions['min_cart'] ?? 0);

            // Check condition against floated base subtotal
            if ($baseSubtotal->toFloat() >= $conditionMinCart) {
                // Calculate this promo's discount value
                if ($promo->discount_type === 'percent') {
                    $calc = $baseSubtotal->multiply((float) $promo->discount_percentage / 100);
                } else {
                    $calc = $promo->discount_amount;
                }

                // Never discount more than subtotal
                if ($calc->amount > $baseSubtotal->amount) {
                    $calc = $baseSubtotal;
                }

                if ($promo->is_stackable) {
                    $stackableDiscount = $stackableDiscount->add($calc);
                } else {
                    if ($calc->amount > $bestNonStackableDiscount->amount) {
                        $bestNonStackableDiscount = $calc;
                    }
                }
            }
        }

        // Rule: take best non-stackable vs all stackables sum
        $discountAuto = $stackableDiscount->amount > $bestNonStackableDiscount->amount
            ? $stackableDiscount
            : $bestNonStackableDiscount;

        if ($discountAuto->amount > $baseSubtotal->amount) {
            $discountAuto = $baseSubtotal;
        }

        $subtotalAfterAuto = $baseSubtotal->subtract($discountAuto);

        // 3. Apply Manual Coupon
        $discountCoupon = Money::of(0, $baseCurrency);
        $appliedCoupon = null;

        if ($request->couponCode && $subtotalAfterAuto->amount > 0) {
            $coupon = Coupon::where('code', $request->couponCode)
                ->where('is_active', true)
                ->where(function ($q) use ($now) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
                })
                ->first();

            if (! $coupon) {
                throw ValidationException::withMessages(['couponCode' => 'Cupón inválido o expirado.']);
            }

            if ($coupon->max_uses !== null) {
                $uses = DB::table('coupon_usages')->where('coupon_id', $coupon->id)->count();
                if ($uses >= $coupon->max_uses) {
                    throw ValidationException::withMessages(['couponCode' => 'El cupón alcanzó su límite de usos.']);
                }
            }

            if ($subtotalAfterAuto->amount < $coupon->min_cart_amount->amount) {
                throw ValidationException::withMessages(['couponCode' => 'No se alcanza el monto mínimo para este cupón.']);
            }

            if ($coupon->discount_type === 'percent') {
                $discountCoupon = $subtotalAfterAuto->multiply((float) $coupon->discount_percentage / 100);
            } else {
                $discountCoupon = $coupon->discount_amount;
            }

            if ($discountCoupon->amount > $subtotalAfterAuto->amount) {
                $discountCoupon = $subtotalAfterAuto;
            }

            $appliedCoupon = $coupon->code;
        }

        $totalDiscount = $discountAuto->add($discountCoupon);
        $subtotalFinal = $baseSubtotal->subtract($totalDiscount);

        if ($pricesIncludeTax) {
            // El precio ya trae el impuesto: se separa, no se suma.
            $finalTotal = $subtotalFinal;
            $netSubtotal = Money::of((int) round($finalTotal->amount / (1 + $taxRate)), $baseCurrency);
            $taxAmount = $finalTotal->subtract($netSubtotal);
        } else {
            $netSubtotal = $subtotalFinal;
            $taxAmount = $netSubtotal->multiply($taxRate);
            $finalTotal = $netSubtotal->add($taxAmount);
        }

        return new CartCalculationResult(
            baseSubtotal: $baseSubtotal,
            discountAuto: $discountAuto,
            discountCoupon: $discountCoupon,
            totalDiscount: $totalDiscount,
            taxAmount: $taxAmount,
            finalTotal: $finalTotal,
            appliedCoupon: $appliedCoupon,
            netSubtotal: $netSubtotal,
        );
    }
}
