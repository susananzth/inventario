<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Sales\Domain\Models\AccountPayment;
use App\Modules\Sales\Domain\Models\AccountsReceivable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RegisterAccountPaymentAction
{
    public function execute(AccountsReceivable $account, int $userId, float $amount, string $paymentMethod, ?string $reference = null): AccountPayment
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'El monto debe ser mayor a 0.']);
        }

        $remaining = (float)$account->total_amount - (float)$account->paid_amount;
        if (round((float)$amount, 2) > round($remaining, 2)) {
            throw ValidationException::withMessages(['amount' => 'El abono excede la deuda restante.']);
        }

        return DB::transaction(function () use ($account, $userId, $amount, $paymentMethod, $reference) {
            $payment = $account->payments()->create([
                'user_id' => $userId,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'reference_number' => $reference,
            ]);

            $newPaidAmount = (float)$account->paid_amount + (float)$amount;
            $status = round($newPaidAmount, 2) >= round((float)$account->total_amount, 2) ? 'paid' : 'partial';

            $account->update([
                'paid_amount' => $newPaidAmount,
                'status' => $status,
            ]);

            return $payment;
        });
    }
}
