<?php

declare(strict_types=1);

namespace App\Modules\Company\Domain\Models;

use App\Shared\Infrastructure\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'fiscal_number',
        'base_currency',
        'fiscal_regime',
        'tax_rate',
        'prices_include_tax',
        'allow_negative_stock',
        'receipt_mode',
    ];

    protected $casts = [
        'tax_rate' => 'decimal:4',
        'prices_include_tax' => 'boolean',
        'allow_negative_stock' => 'boolean',
    ];

    /**
     * La empresa activa (la del usuario o, en modo autoinstalable, la única).
     */
    public static function current(): self
    {
        return self::query()->findOrFail(resolve(TenantContext::class)->requireId());
    }

    /** @return HasMany<Branch, $this> */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}
