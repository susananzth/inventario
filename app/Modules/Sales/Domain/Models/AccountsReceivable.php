<?php

declare(strict_types=1);

namespace App\Modules\Sales\Domain\Models;

use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Casts\MoneyCast;
use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Money|null $total_amount
 * @property Money|null $paid_amount
 */
final class AccountsReceivable extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'customer_id',
        'total_amount',
        'paid_amount',
        'due_date',
        'status',
    ];

    protected $casts = [
        'total_amount' => MoneyCast::class.':total_amount_value,total_amount_currency',
        'paid_amount' => MoneyCast::class.':paid_amount_value,paid_amount_currency',
        'due_date' => 'date',
    ];

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return HasMany<AccountPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(AccountPayment::class, 'accounts_receivable_id');
    }
}
