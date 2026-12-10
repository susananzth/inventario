<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Listeners;

use App\Modules\Accounting\Application\Actions\CreateAccountingEntryAction;
use App\Modules\Sales\Domain\Events\SaleCreated;
use App\Modules\Sales\Domain\Models\Sale;

final readonly class GenerateEntryFromSaleListener
{
    public function __construct(private CreateAccountingEntryAction $createAction) {}

    public function handle(SaleCreated $event): void
    {
        $sale = $event->sale;

        $debits = [];
        $credits = [];

        // Debit definition based on payment condition
        if ($sale->payment_condition === 'contado') {
            $debits[] = [
                'account' => '101', // Caja
                'amount' => $sale->total,
            ];
        } else {
            $debits[] = [
                'account' => '121', // Facturas, Boletas por Cobrar
                'amount' => $sale->total,
            ];
        }

        // Credit definitions
        $credits[] = [
            'account' => '701', // Ventas mercadería
            'amount' => $sale->subtotal,
        ];

        if ($sale->tax_amount->amount > 0) {
            $credits[] = [
                'account' => '4011', // IGV
                'amount' => $sale->tax_amount,
            ];
        }

        $this->createAction->execute(
            branchId: $sale->branch_id,
            referenceType: Sale::class,
            referenceId: $sale->id,
            description: 'Venta Ticket #'.$sale->id,
            date: $sale->created_at->toDateString(),
            debits: $debits,
            credits: $credits
        );
    }
}
