<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Models;

use App\Shared\Infrastructure\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Entry extends Model
{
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

    public function reference()
    {
        return $this->morphTo('reference');
    }

    public function details(): HasMany
    {
        return $this->hasMany(EntryDetail::class, 'accounting_entry_id');
    }
}
