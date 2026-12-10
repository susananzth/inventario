<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Models;

use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Money|null $money_amount
 */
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

    /** @return BelongsTo<Entry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class, 'accounting_entry_id');
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_code', 'code');
    }
}
