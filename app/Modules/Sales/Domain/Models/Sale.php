<?php

declare(strict_types=1);

namespace App\Modules\Sales\Domain\Models;

use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Identity\Domain\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'cash_register_session_id',
        'user_id',
        'customer_id',
        'subtotal',
        'discount',
        'tax_amount',
        'total',
        'payment_condition',
        'fiscal_document_type',
        'fiscal_document_number',
        'fiscal_status',
        'fiscal_errors',
        'status',
    ];

    protected $casts = [
        'subtotal' => \App\Shared\Infrastructure\Casts\MoneyCast::class.':subtotal_amount,subtotal_currency',
        'discount' => \App\Shared\Infrastructure\Casts\MoneyCast::class.':discount_amount,discount_currency',
        'tax_amount' => \App\Shared\Infrastructure\Casts\MoneyCast::class.':tax_amount_value,tax_amount_currency',
        'total' => \App\Shared\Infrastructure\Casts\MoneyCast::class.':total_amount,total_currency',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class, 'cash_register_session_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }
}
