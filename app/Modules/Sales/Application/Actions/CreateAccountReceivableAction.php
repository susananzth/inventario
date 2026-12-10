<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Sales\Domain\Models\AccountsReceivable;
use App\Modules\Sales\Domain\Models\Sale;
use App\Shared\Domain\ValueObjects\Money;

final class CreateAccountReceivableAction
{
    public function execute(Sale $sale): AccountsReceivable
    {
        // For MVP, default due date could be +30 days, or left null
        return AccountsReceivable::create([
            'sale_id' => $sale->id,
            'customer_id' => $sale->customer_id ?? 0, // Fallback if 0
            'total_amount' => $sale->total,
            'paid_amount' => Money::fromFloat(0),
            'due_date' => now()->addDays(30)->toDateString(),
            'status' => 'pending',
        ]);
    }
}
