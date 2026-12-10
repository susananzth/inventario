<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Listeners;

use App\Modules\Accounting\Application\Actions\CreateAccountingEntryAction;
use App\Modules\Sales\Domain\Events\SaleReturned;
use App\Modules\Sales\Domain\Models\SaleReturn;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Domain\ValueObjects\Money;

final readonly class GenerateEntryFromSaleReturnListener
{
    public function __construct(
        private CreateAccountingEntryAction $createAction,
        private CompanySettingsProvider $settings,
    ) {}

    public function handle(SaleReturned $event): void
    {
        $return = $event->saleReturn;

        $debits = [];
        $credits = [];

        $settings = $this->settings->current();
        $currency = $return->total_refunded->currency;
        $totalFloat = $return->total_refunded->toFloat();
        $divisor = 1 + $settings->taxRate; // lo reembolsado ya incluye el impuesto en ambos modos
        $subtotalFloat = round($totalFloat / $divisor, 2);
        $taxFloat = round($totalFloat - $subtotalFloat, 2);

        // Reverse of sale
        // Debit
        $debits[] = [
            'account' => '74', // Descuentos y Bonificaciones (o devoluciones)
            'amount' => Money::fromFloat($subtotalFloat, $currency),
        ];

        if ($taxFloat > 0) {
            $debits[] = [
                'account' => '4011', // IGV
                'amount' => Money::fromFloat($taxFloat, $currency),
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
            referenceType: SaleReturn::class,
            referenceId: $return->id,
            description: 'Devolución de Venta #'.$return->sale_id,
            date: $return->created_at->toDateString(),
            debits: $debits,
            credits: $credits
        );
    }
}
