<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Listeners;

use App\Modules\Accounting\Application\Actions\CreateAccountingEntryAction;
use App\Modules\Sales\Domain\Events\AccountPaymentRegistered;
use App\Modules\Sales\Domain\Models\AccountPayment;

final readonly class GenerateEntryFromAccountPaymentListener
{
    public function __construct(private CreateAccountingEntryAction $createAction) {}

    public function handle(AccountPaymentRegistered $event): void
    {
        $payment = $event->payment;
        $payment->load(['account.sale']);
        $ar = $payment->account;

        $debits = [];
        $credits = [];

        // Debit Caja/Bancos
        $debits[] = [
            'account' => '101',
            'amount' => $payment->amount_paid,
        ];

        // Credit Cuentas por Cobrar
        $credits[] = [
            'account' => '121',
            'amount' => $payment->amount_paid,
        ];

        $this->createAction->execute(
            branchId: $ar->sale->branch_id ?? null,
            referenceType: AccountPayment::class,
            referenceId: $payment->id,
            description: 'Cobro parcial/total asociado a Venta #'.$ar->sale_id,
            date: $payment->created_at->toDateString(),
            debits: $debits,
            credits: $credits
        );
    }
}
