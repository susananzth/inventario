<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Listeners;

use App\Modules\Accounting\Application\Actions\CreateAccountingEntryAction;
use App\Modules\Sales\Domain\Events\SaleReturned;
use App\Shared\Domain\ValueObjects\Money;

final class GenerateEntryFromSaleReturnListener
{
    public function __construct(private CreateAccountingEntryAction $createAction) {}

    public function handle(SaleReturned $event): void
    {
        $return = $event->saleReturn;

        $debits = [];
        $credits = [];

        $totalFloat = $return->total_refunded->toFloat();
        $subtotalFloat = round($totalFloat / 1.18, 2);
        $taxFloat = $totalFloat - $subtotalFloat;

        // Reverse of sale
        // Debit
        $debits[] = [
            'account' => '74', // Descuentos y Bonificaciones (o devoluciones)
            'amount' => Money::fromFloat($subtotalFloat),
        ];

        if ($taxFloat > 0) {
            $debits[] = [
                'account' => '4011', // IGV
                'amount' => Money::fromFloat($taxFloat),
            ];
        }

        // Credit (salida de caja o descuento a cuenta x cobrar)
        // For MVP, we assume cash return or generic 101 reverse
        // More complex logic checks original payment condition, defaulting to Caja for now.
        $credits[] = [
            'account' => '101',
            'amount' => $return->total_refunded,
        ];

        $this->createAction->execute(
            branchId: $return->sale->branch_id ?? null,
            referenceType: 'App\Modules\Sales\Domain\Models\SaleReturn',
            referenceId: $return->id,
            description: 'Devolución de Venta #'.$return->sale_id,
            date: $return->created_at->toDateString(),
            debits: $debits,
            credits: $credits
        );
    }
}
