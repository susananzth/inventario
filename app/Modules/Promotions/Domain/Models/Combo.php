<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Domain\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Combo extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price' => \App\Shared\Infrastructure\Casts\MoneyCast::class.':price_amount,price_currency',
        'is_active' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ComboItem::class);
    }
}
