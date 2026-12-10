<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Sales\Application\DTOs\SaleData;
use App\Modules\Sales\Domain\Events\SaleCreated;
use App\Modules\Sales\Domain\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateSaleAction
{
    public function execute(SaleData $data): Sale
    {
        if (empty($data->items)) {
            throw ValidationException::withMessages(['items' => 'La venta debe contener al menos un producto.']);
        }

        if (empty($data->payments) && $data->payment_condition !== 'credito') {
            throw ValidationException::withMessages(['payments' => 'Debe registrar al menos un método de pago.']);
        }

        $this->assertConsistentAmounts($data);

        if ($data->idempotency_key !== null) {
            $existing = Sale::where('idempotency_key', $data->idempotency_key)->first();

            if ($existing) {
                return $existing;
            }
        }

        if ($data->payment_condition !== 'credito') {
            $paymentsTotal = collect($data->payments)->reduce(
                fn ($carry, $payment) => $carry + $payment->amount->amount, 0
            );
            if ($paymentsTotal < $data->total->amount) {
                throw ValidationException::withMessages(['payment' => 'El monto pagado es insuficiente.']);
            }
        }

        return DB::transaction(function () use ($data) {
            $sale = Sale::create([
                'branch_id' => $data->branch_id,
                'cash_register_session_id' => $data->cash_register_session_id,
                'user_id' => $data->user_id,
                'customer_id' => $data->customer_id,
                'subtotal' => $data->subtotal,
                'discount' => $data->discount,
                'tax_amount' => $data->tax_amount,
                'total' => $data->total,
                'payment_condition' => $data->payment_condition,
                'receipt_type' => $data->receipt_type,
                'customer_doc_type' => $data->customer_doc_type,
                'customer_doc_number' => $data->customer_doc_number,
                'customer_name' => $data->customer_name,
                'customer_address' => $data->customer_address,
                'status' => 'completada',
                'idempotency_key' => $data->idempotency_key,
            ]);

            foreach ($data->items as $item) {
                $sale->items()->create([
                    'variant_id' => $item->variant_id,
                    'combo_id' => $item->combo_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $item->subtotal,
                ]);
            }

            foreach ($data->payments as $payment) {
                $sale->payments()->create([
                    'payment_method' => $payment->payment_method,
                    'amount' => $payment->amount,
                    'reference_number' => $payment->reference_number,
                ]);
            }

            event(new SaleCreated($sale));

            if ($sale->payment_condition === 'credito') {
                resolve(CreateAccountReceivableAction::class)->execute($sale);
            }

            return $sale;
        });
    }

    /**
     * Un cliente manipulado no puede colar totales que no cuadran con sus líneas.
     *
     * @throws ValidationException
     */
    private function assertConsistentAmounts(SaleData $data): void
    {
        if ($data->subtotal->amount + $data->tax_amount->amount !== $data->total->amount) {
            throw ValidationException::withMessages(['total' => 'Los montos de la venta no cuadran.']);
        }

        foreach ($data->items as $item) {
            if ($item->quantity <= 0 || $item->unit_price->amount < 0) {
                throw ValidationException::withMessages(['items' => 'Una línea de la venta no es válida.']);
            }

            if ($item->unit_price->multiply($item->quantity)->amount !== $item->subtotal->amount) {
                throw ValidationException::withMessages(['items' => 'El subtotal de una línea no cuadra con su precio.']);
            }
        }
    }
}
