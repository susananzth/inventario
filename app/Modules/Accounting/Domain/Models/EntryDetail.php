<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Models;

use App\Shared\Infrastructure\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class EntryDetail extends Model
{
    use HasFactory;

    protected $table = 'accounting_entry_details';

    protected $fillable = [
        'accounting_entry_id',
        'account_code',
        'type', // debit or credit
        'amount',
        'currency',
    ];

    protected $casts = [
        'money_amount' => MoneyCast::class.':amount,currency',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class, 'accounting_entry_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_code', 'code');
    }
}
