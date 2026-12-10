<?php

declare(strict_types=1);

namespace App\Modules\Sales\Domain\Models;

use App\Modules\Identity\Domain\Models\User;
use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Money|null $amount_paid
 */
final class AccountPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'accounts_receivable_id',
        'user_id',
        'amount_paid',
        'amount_paid_value',
        'amount_paid_currency',
        'exchange_rate',
        'payment_method',
        'reference_number',
        'paid_at',
    ];

    protected $casts = [
        'amount_paid' => MoneyCast::class.':amount_paid_value,amount_paid_currency',
        'exchange_rate' => 'decimal:6',
        'paid_at' => 'datetime',
    ];

    /** @return BelongsTo<AccountsReceivable, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(AccountsReceivable::class, 'accounts_receivable_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
