<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Unit extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'name',
        'short_name',
    ];
}
