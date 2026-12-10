<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Models;

use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Casts\MoneyCast;
use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property Money|null $total_debit
 * @property Money|null $total_credit
 */
final class Entry extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $table = 'accounting_entries';

    protected $fillable = [
        'branch_id',
        'reference_type',
        'reference_id',
        'description',
        'entry_date',
        'total_debit_amount',
        'total_debit_currency',
        'total_credit_amount',
        'total_credit_currency',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'total_debit' => MoneyCast::class.':total_debit_amount,total_debit_currency',
        'total_credit' => MoneyCast::class.':total_credit_amount,total_credit_currency',
    ];

    public function reference(): MorphTo
    {
        return $this->morphTo('reference');
    }

    /** @return HasMany<EntryDetail, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(EntryDetail::class, 'accounting_entry_id');
    }
}
