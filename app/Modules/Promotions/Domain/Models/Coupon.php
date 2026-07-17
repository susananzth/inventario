<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Domain\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'max_uses',
        'expires_at',
        'min_cart_amount',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'min_cart_amount' => 'decimal:2',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];
}
