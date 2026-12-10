<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Variant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'attributes',
        'qr_code',
        'cost',
        'price',
    ];

    protected $casts = [
        'attributes' => 'array',
        'cost' => \App\Shared\Infrastructure\Casts\MoneyCast::class . ':cost_amount,cost_currency',
        'price' => \App\Shared\Infrastructure\Casts\MoneyCast::class . ':price_amount,price_currency',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
