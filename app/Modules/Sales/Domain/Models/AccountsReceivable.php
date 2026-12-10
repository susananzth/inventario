<?php

declare(strict_types=1);

namespace App\Modules\Sales\Domain\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AccountsReceivable extends Model
{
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
        'total_amount' => \App\Shared\Infrastructure\Casts\MoneyCast::class.':total_amount_value,total_amount_currency',
        'paid_amount' => \App\Shared\Infrastructure\Casts\MoneyCast::class.':paid_amount_value,paid_amount_currency',
        'due_date' => 'date',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(AccountPayment::class, 'accounts_receivable_id');
    }
}
