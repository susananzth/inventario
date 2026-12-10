<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Casts\MoneyCast;
use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Money|null $cost
 * @property Money|null $price
 */
final class Variant extends Model
{
    use BelongsToCompany;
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
        'cost' => MoneyCast::class.':cost_amount,cost_currency',
        'price' => MoneyCast::class.':price_amount,price_currency',
    ];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
