<?php

declare(strict_types=1);

namespace App\Modules\Promotions\Domain\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Promotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'discount_type', // 'fixed', 'percent'
        'discount_value',
        'start_date',
        'end_date',
        'is_stackable',
        'conditions',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_stackable' => 'boolean',
        'is_active' => 'boolean',
        'conditions' => 'array',
    ];
}
