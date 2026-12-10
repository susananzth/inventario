<?php

declare(strict_types=1);

namespace App\Modules\Sales\Domain\Models;

use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Identity\Domain\Models\User;
use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Casts\MoneyCast;
use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Money|null $subtotal
 * @property Money|null $discount
 * @property Money|null $tax_amount
 * @property Money|null $total
 */
final class Sale extends Model
{
    use BelongsToCompany;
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
        'receipt_type',
        'customer_doc_type',
        'customer_doc_number',
        'customer_name',
        'customer_address',
        'fiscal_document_type',
        'fiscal_document_number',
        'fiscal_status',
        'fiscal_errors',
        'status',
        'idempotency_key',
    ];

    protected $casts = [
        'subtotal' => MoneyCast::class.':subtotal_amount,subtotal_currency',
        'discount' => MoneyCast::class.':discount_amount,discount_currency',
        'tax_amount' => MoneyCast::class.':tax_amount_value,tax_amount_currency',
        'total' => MoneyCast::class.':total_amount,total_currency',
    ];

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<CashRegisterSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class, 'cash_register_session_id');
    }

    /** @return HasMany<SaleItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** @return HasMany<SalePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }
}
