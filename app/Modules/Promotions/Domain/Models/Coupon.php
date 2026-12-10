<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Domain\Models;

use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Casts\MoneyCast;
use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property Money|null $discount_amount
 * @property Money|null $min_cart_amount
 */
final class Coupon extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'code',
        'discount_type',
        'discount_amount',
        'discount_currency',
        'discount_percentage',
        'max_uses',
        'expires_at',
        'min_cart_amount',
        'min_cart_amount_currency',
        'is_active',
    ];

    protected $casts = [
        'discount_amount' => MoneyCast::class.':discount_amount,discount_currency',
        'discount_percentage' => 'decimal:2',
        'min_cart_amount' => MoneyCast::class.':min_cart_amount_value,min_cart_amount_currency',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];
}
