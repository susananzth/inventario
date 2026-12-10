<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Sales\Domain\Events\AccountPaymentRegistered;
use App\Modules\Sales\Domain\Models\AccountPayment;
use App\Modules\Sales\Domain\Models\AccountsReceivable;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RegisterAccountPaymentAction
{
    public function execute(AccountsReceivable $account, int $userId, Money $amount, string $paymentMethod, ?string $reference = null): AccountPayment
    {
        if ($amount->amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'El monto debe ser mayor a 0.']);
        }

        $remaining = $account->total_amount->subtract($account->paid_amount);
        if ($amount->amount > $remaining->amount) {
            throw ValidationException::withMessages(['amount' => 'El abono excede la deuda restante.']);
        }

        return DB::transaction(function () use ($account, $userId, $amount, $paymentMethod, $reference) {
            $payment = $account->payments()->create([
                'user_id' => $userId,
                'amount_paid' => $amount,
                'payment_method' => $paymentMethod,
                'reference_number' => $reference,
            ]);

            $newPaidAmount = $account->paid_amount->add($amount);
            $status = $newPaidAmount->amount >= $account->total_amount->amount ? 'paid' : 'partial';

            $account->update([
                'paid_amount' => $newPaidAmount,
                'status' => $status,
            ]);

            $payment->load(['account.sale']); /* explicit load */
            event(new AccountPaymentRegistered($payment));

            return $payment;
        });
    }
}
