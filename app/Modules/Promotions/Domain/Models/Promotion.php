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
 */
final class Promotion extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'name',
        'discount_type', // 'fixed', 'percent'
        'discount_amount',
        'discount_currency',
        'discount_percentage',
        'start_date',
        'end_date',
        'is_stackable',
        'conditions',
        'is_active',
    ];

    protected $casts = [
        'discount_amount' => MoneyCast::class.':discount_amount,discount_currency',
        'discount_percentage' => 'decimal:2',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_stackable' => 'boolean',
        'is_active' => 'boolean',
        'conditions' => 'array',
    ];
}
