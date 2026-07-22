<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Sales\Application\DTOs\SaleReturnData;
use App\Modules\Sales\Domain\Events\SaleReturned;
use App\Modules\Sales\Domain\Models\Sale;
use App\Modules\Sales\Domain\Models\SaleItem;
use App\Modules\Sales\Domain\Models\SaleReturn;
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
            $totalRefunded = \App\Shared\Domain\ValueObjects\Money::fromFloat(0);
            
            $saleReturn = SaleReturn::create([
                'sale_id' => $sale->id,
                'user_id' => $data->user_id,
                'reason' => $data->reason,
                'total_refunded' => $totalRefunded, // calculated below
            ]);

            foreach ($data->items as $returnItemData) {
                $saleItem = SaleItem::findOrFail($returnItemData->sale_item_id);
                
                // Prevent returning more than bought
                $previouslyReturned = $saleItem->sale->items()
                    ->join('sale_return_items', 'sale_items.id', '=', 'sale_return_items.sale_item_id')
                    ->where('sale_item_id', $saleItem->id)
                    ->sum('sale_return_items.quantity');
                
                $maxToReturn = $saleItem->quantity - $previouslyReturned;
                
                if (round($returnItemData->quantity, 4) > round((float)$maxToReturn, 4)) {
                    throw ValidationException::withMessages([
                        'quantity' => "La cantidad devuelta excede lo comprado para el item ID {$saleItem->id}."
                    ]);
                }

                $refundAmount = $saleItem->unit_price->multiply((float) $returnItemData->quantity);
                $totalRefunded = $totalRefunded->add($refundAmount);

                $saleReturn->items()->create([
                    'sale_item_id' => $saleItem->id,
                    'quantity' => $returnItemData->quantity,
                    'inventory_condition' => $returnItemData->inventory_condition,
                ]);
            }

            $saleReturn->update(['total_refunded' => $totalRefunded]);

            SaleReturned::dispatch($saleReturn);

            return $saleReturn->load('items.saleItem');
        });
    }
}
