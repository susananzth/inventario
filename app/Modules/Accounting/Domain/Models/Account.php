<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Account extends Model
{
    use HasFactory;

    protected $table = 'accounting_accounts';

    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'name',
        'type', // asset, liability, equity, income, expense
        'is_group',
        'is_active',
    ];

    protected $casts = [
        'is_group' => 'boolean',
        'is_active' => 'boolean',
    ];
}
