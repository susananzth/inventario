<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Domain\Models;

use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $branch_id
 * @property string $document_type
 * @property string $series
 * @property int $last_number
 * @property bool $is_active
 */
final class FiscalSeries extends Model
{
    use BelongsToCompany;

    protected $table = 'fiscal_series';

    protected $fillable = [
        'branch_id',
        'document_type',
        'series',
        'last_number',
        'is_active',
    ];

    protected $casts = [
        'last_number' => 'integer',
        'is_active' => 'boolean',
    ];
}
