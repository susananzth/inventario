<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Sales\Domain\Models\CashRegisterSession;

final class CloseRegisterAction
{
    public function execute(CashRegisterSession $session, float $actualCloseAmount, ?string $notes = null): CashRegisterSession
    {
        // Compute expected amount. Opening + Cash sales - Withdrawals (if implemented). 
        // For MVP, expected = opening + cash sales
        $cashSalesTotal = $session->cashRegister->branch->sales()
            ->where('cash_register_session_id', $session->id)
            ->where('status', 'completada')
            ->join('sale_payments', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sale_payments.payment_method', 'efectivo')
            ->sum('sale_payments.amount');

        $expectedCloseAmount = $session->opening_amount + $cashSalesTotal;
        $difference = $actualCloseAmount - $expectedCloseAmount;

        $session->update([
            'closed_at' => now(),
            'expected_close_amount' => $expectedCloseAmount,
            'actual_close_amount' => $actualCloseAmount,
            'difference' => $difference,
            'close_notes' => $notes,
        ]);

        return $session;
    }
}
