<?php

namespace Database\Seeders;

use App\Modules\Accounting\Application\Actions\CreateAccountingEntryAction;
use App\Modules\Company\Domain\Models\Branch;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Database\Seeder;

class PurchasesSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::first();
        if (! $branch) {
            return;
        }

        $createAction = resolve(CreateAccountingEntryAction::class);

        for ($i = 1; $i <= 5; $i++) {
            $amount = random_int(500, 5000);
            $igv = $amount * 0.18;
            $total = $amount + $igv;

            $debits = [
                ['account' => '601', 'amount' => Money::fromFloat((float) $amount)],
                ['account' => '4011', 'amount' => Money::fromFloat($igv)],
            ];
            $credits = [
                ['account' => '421', 'amount' => Money::fromFloat($total)],
            ];

            // Generating raw entry pretending it's a Purchase
            $createAction->execute(
                branchId: $branch->id,
                referenceType: 'App\Modules\Purchases\Domain\Models\Purchase',
                referenceId: $i,
                description: 'Factura de Compra F001-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT).' a Proveedor X',
                date: now()->subDays(random_int(1, 10))->toDateString(),
                debits: $debits,
                credits: $credits
            );

            // Destino de compras
            $debitsDest = [
                ['account' => '201', 'amount' => Money::fromFloat((float) $amount)],
            ];
            $creditsDest = [
                ['account' => '691', 'amount' => Money::fromFloat((float) $amount)], // Simplificado o variación existencias
            ];

            $createAction->execute(
                branchId: $branch->id,
                referenceType: 'App\Modules\Purchases\Domain\Models\Purchase',
                referenceId: $i,
                description: 'Destino de Compra y entrada a almacén F001-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                date: now()->subDays(random_int(1, 10))->toDateString(),
                debits: $debitsDest,
                credits: $creditsDest
            );
        }
    }
}
