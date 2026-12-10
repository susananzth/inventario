<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Domain\Models;

use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Casts\MoneyCast;
use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Money|null $price
 */
final class Combo extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price' => MoneyCast::class.':price_amount,price_currency',
        'is_active' => 'boolean',
    ];

    /** @return HasMany<ComboItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ComboItem::class);
    }
}
