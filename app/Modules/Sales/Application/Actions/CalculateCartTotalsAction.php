<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Promotions\Domain\Models\Coupon;
use App\Modules\Promotions\Domain\Models\Promotion;
use App\Modules\Sales\Application\DTOs\CartCalculationRequest;
use App\Modules\Sales\Application\DTOs\CartCalculationResult;
use Illuminate\Validation\ValidationException;

final class CalculateCartTotalsAction
{
    public function execute(CartCalculationRequest $request, float $taxRate = 0.0): CartCalculationResult
    {
        // 1. Calculate Base Price
        $baseSubtotal = 0.0;
        foreach ($request->items as $item) {
            $baseSubtotal += ($item->quantity * $item->unitPrice);
        }

        // 2. Apply Auto Promotions
        $discountAuto = 0.0;
        $now = now();
        $activePromos = Promotion::where('is_active', true)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->get();

        $stackableDiscount = 0.0;
        $bestNonStackableDiscount = 0.0;

        foreach ($activePromos as $promo) {
            // For MVP, condition evaluating is kept simple (e.g. global cart > X)
            $conditionMinCart = $promo->conditions['min_cart'] ?? 0;
            if ($baseSubtotal >= $conditionMinCart) {
                // Calculate this promo's discount value
                $calc = $promo->discount_type === 'percent' 
                    ? ($baseSubtotal * ($promo->discount_value / 100))
                    : $promo->discount_value;

                // Never discount more than subtotal
                $calc = min($calc, $baseSubtotal);

                if ($promo->is_stackable) {
                    $stackableDiscount += $calc;
                } else {
                    if ($calc > $bestNonStackableDiscount) {
                        $bestNonStackableDiscount = $calc;
                    }
                }
            }
        }

        // Rule: take best non-stackable vs all stackables sum
        $discountAuto = max($stackableDiscount, $bestNonStackableDiscount);
        $discountAuto = min($discountAuto, $baseSubtotal); // safeguard
        
        $subtotalAfterAuto = $baseSubtotal - $discountAuto;

        // 3. Apply Manual Coupon
        $discountCoupon = 0.0;
        $appliedCoupon = null;

        if ($request->couponCode && $subtotalAfterAuto > 0) {
            $coupon = Coupon::where('code', $request->couponCode)
                ->where('is_active', true)
                ->where(function($q) use ($now) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
                })
                ->first();

            if (!$coupon) {
                throw ValidationException::withMessages(['couponCode' => 'Cupón inválido o expirado.']);
            }

            if ($coupon->max_uses !== null) {
                $uses = \Illuminate\Support\Facades\DB::table('coupon_usages')->where('coupon_id', $coupon->id)->count();
                if ($uses >= $coupon->max_uses) {
                    throw ValidationException::withMessages(['couponCode' => 'El cupón alcanzó su límite de usos.']);
                }
            }

            if ($subtotalAfterAuto < $coupon->min_cart_amount) {
                throw ValidationException::withMessages(['couponCode' => 'No se alcanza el monto mínimo para este cupón.']);
            }

            $discountCoupon = $coupon->discount_type === 'percent'
                ? ($subtotalAfterAuto * ((float)$coupon->discount_value / 100))
                : (float)$coupon->discount_value;
                
            $discountCoupon = min($discountCoupon, $subtotalAfterAuto);
            $appliedCoupon = $coupon->code;
        }

        $totalDiscount = $discountAuto + $discountCoupon;
        $subtotalFinal = $baseSubtotal - $totalDiscount;
        
        $taxAmount = $subtotalFinal * $taxRate;
        $finalTotal = $subtotalFinal + $taxAmount;

        return new CartCalculationResult(
            baseSubtotal: $baseSubtotal,
            discountAuto: $discountAuto,
            discountCoupon: $discountCoupon,
            totalDiscount: $totalDiscount,
            taxAmount: $taxAmount,
            finalTotal: $finalTotal,
            appliedCoupon: $appliedCoupon
        );
    }
}
