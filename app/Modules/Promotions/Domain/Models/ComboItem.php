<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Domain\Models;

use App\Modules\Catalog\Domain\Models\Variant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ComboItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'combo_id',
        'variant_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
    ];

    public function combo(): BelongsTo
    {
        return $this->belongsTo(Combo::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}
