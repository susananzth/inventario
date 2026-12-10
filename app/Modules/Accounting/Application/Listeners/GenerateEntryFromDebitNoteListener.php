<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Listeners;

use App\Modules\Accounting\Application\Actions\CreateAccountingEntryAction;
use App\Shared\Domain\Events\DebitNoteRecorded;
use App\Shared\Domain\ValueObjects\Money;

/**
 * Nota de débito: cuenta por cobrar contra el ingreso que corresponde al motivo y el IGV.
 * Si la nota se da de baja, el mismo asiento al revés.
 */
final readonly class GenerateEntryFromDebitNoteListener
{
    public const string REFERENCE_TYPE = 'fiscal_debit_note';

    private const array INCOME_ACCOUNTS = [
        DebitNoteRecorded::INTEREST => '772',       // Ingresos financieros: intereses
        DebitNoteRecorded::VALUE_INCREASE => '701', // Ventas de mercaderías
        DebitNoteRecorded::PENALTY => '759',        // Otros ingresos de gestión
    ];

    public function __construct(private CreateAccountingEntryAction $createAction) {}

    public function handle(DebitNoteRecorded $event): void
    {
        $money = fn (int $cents) => Money::of($cents, $event->currency);

        $receivable = [['account' => '121', 'amount' => $money($event->totalAmount)]];
        $income = [['account' => self::INCOME_ACCOUNTS[$event->reasonCode] ?? '759', 'amount' => $money($event->taxedAmount)]];
        if ($event->taxAmount > 0) {
            $income[] = ['account' => '4011', 'amount' => $money($event->taxAmount)];
        }

        $this->createAction->execute(
            branchId: null,
            referenceType: self::REFERENCE_TYPE,
            referenceId: $event->documentId,
            description: ($event->reversal ? 'Baja de nota de débito ' : 'Nota de débito ').$event->documentNumber,
            date: $event->date,
            debits: $event->reversal ? $income : $receivable,
            credits: $event->reversal ? $receivable : $income,
        );
    }
}
