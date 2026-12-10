<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Actions;

use App\Modules\Accounting\Domain\Models\Entry;
use App\Modules\Accounting\Domain\Models\EntryDetail;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateAccountingEntryAction
{
    /**
     * @param  array  $debits  array of ['account' => 'code', 'amount' => Money]
     * @param  array  $credits  array of ['account' => 'code', 'amount' => Money]
     */
    public function execute(
        ?int $branchId,
        string $referenceType,
        int $referenceId,
        string $description,
        string $date,
        array $debits,
        array $credits
    ): Entry {
        $totalDebit = 0;
        $totalCredit = 0;
        $currencyDebit = '';
        $currencyCredit = '';

        foreach ($debits as $dr) {
            $totalDebit += $dr['amount']->amount;
            $currencyDebit = $dr['amount']->currency; // Requires single-currency entries
        }

        foreach ($credits as $cr) {
            $totalCredit += $cr['amount']->amount;
            $currencyCredit = $cr['amount']->currency;
        }

        if ($totalDebit !== $totalCredit || $currencyDebit !== $currencyCredit) {
            throw new InvalidArgumentException(
                "El asiento no cuadra: débitos {$totalDebit} {$currencyDebit} vs créditos {$totalCredit} {$currencyCredit}."
            );
        }

        return DB::transaction(function () use (
            $branchId, $referenceType, $referenceId, $description, $date,
            $debits, $credits, $totalDebit, $currencyDebit, $totalCredit, $currencyCredit
        ) {
            $entry = Entry::create([
                'branch_id' => $branchId,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
                'entry_date' => $date,
                'total_debit_amount' => $totalDebit,
                'total_debit_currency' => $currencyDebit,
                'total_credit_amount' => $totalCredit,
                'total_credit_currency' => $currencyCredit,
            ]);

            foreach ($debits as $dr) {
                EntryDetail::create([
                    'accounting_entry_id' => $entry->id,
                    'account_code' => $dr['account'],
                    'type' => 'debit',
                    'amount' => $dr['amount']->amount,
                    'currency' => $dr['amount']->currency,
                ]);
            }

            foreach ($credits as $cr) {
                EntryDetail::create([
                    'accounting_entry_id' => $entry->id,
                    'account_code' => $cr['account'],
                    'type' => 'credit',
                    'amount' => $cr['amount']->amount,
                    'currency' => $cr['amount']->currency,
                ]);
            }

            return $entry;
        });
    }
}
