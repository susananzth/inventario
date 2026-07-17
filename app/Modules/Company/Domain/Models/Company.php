<?php

declare(strict_types=1);

namespace App\Modules\Company\Domain\Models;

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
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}
