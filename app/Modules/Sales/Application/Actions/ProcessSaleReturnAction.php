<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Sales\Application\DTOs\SaleReturnData;
use App\Modules\Sales\Domain\Events\SaleReturned;
use App\Modules\Sales\Domain\Models\Sale;
use App\Modules\Sales\Domain\Models\SaleReturn;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProcessSaleReturnAction
{
    public function execute(SaleReturnData $data): SaleReturn
    {
        if (empty($data->items)) {
            throw ValidationException::withMessages(['items' => 'Debe seleccionar al menos un producto para devolver.']);
        }

        $sale = Sale::findOrFail($data->sale_id);

        return DB::transaction(function () use ($data, $sale) {
            $currency = $sale->total->currency;
            $listedReturned = 0;

            $saleReturn = SaleReturn::create([
                'sale_id' => $sale->id,
                'user_id' => $data->user_id,
                'reason' => $data->reason,
                'total_refunded' => Money::of(0, $currency), // se calcula abajo
            ]);

            foreach ($data->items as $returnItemData) {
                // Solo ítems de esta venta: impide devolver ítems de otra venta (o de otra empresa).
                $saleItem = $sale->items()->findOrFail($returnItemData->sale_item_id);

                // Prevent returning more than bought
                $previouslyReturned = $saleItem->sale->items()
                    ->join('sale_return_items', 'sale_items.id', '=', 'sale_return_items.sale_item_id')
                    ->where('sale_item_id', $saleItem->id)
                    ->sum('sale_return_items.quantity');

                $maxToReturn = $saleItem->quantity - $previouslyReturned;

                if (round($returnItemData->quantity, 4) > round((float) $maxToReturn, 4)) {
                    throw ValidationException::withMessages([
                        'quantity' => "La cantidad devuelta excede lo comprado para el item ID {$saleItem->id}.",
                    ]);
                }

                $listedReturned += $saleItem->unit_price->multiply((float) $returnItemData->quantity)->amount;

                $saleReturn->items()->create([
                    'sale_item_id' => $saleItem->id,
                    'quantity' => $returnItemData->quantity,
                    'inventory_condition' => $returnItemData->inventory_condition,
                ]);
            }

            $saleReturn->update(['total_refunded' => Money::of($this->refundFor($sale, $saleReturn, $listedReturned), $currency)]);

            event(new SaleReturned($saleReturn));

            return $saleReturn->load('items.saleItem');
        });
    }

    /**
     * Se devuelve lo que el cliente pagó por lo devuelto: el precio de lista con el mismo
     * descuento que tuvo la venta y con el impuesto (en los dos modos de precio). La última
     * devolución completa el total para que la suma de reembolsos nunca pase lo cobrado.
     */
    private function refundFor(Sale $sale, SaleReturn $saleReturn, int $listedReturned): int
    {
        $listedSale = (int) $sale->items()->sum('subtotal_amount');
        $alreadyRefunded = (int) SaleReturn::query()->where('sale_id', $sale->id)
            ->whereKeyNot($saleReturn->id)->sum('total_refunded_amount');
        $remaining = max(0, $sale->total->amount - $alreadyRefunded);

        $sold = (float) $sale->items()->sum('quantity');
        $returned = (float) $sale->items()
            ->join('sale_return_items', 'sale_items.id', '=', 'sale_return_items.sale_item_id')
            ->sum('sale_return_items.quantity');

        if (round($returned, 4) >= round($sold, 4)) {
            return $remaining;
        }

        $refund = $listedSale > 0 ? (int) round($listedReturned * $sale->total->amount / $listedSale) : 0;

        return min($refund, $remaining);
    }
}
