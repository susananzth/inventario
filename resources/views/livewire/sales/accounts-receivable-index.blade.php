<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Cuentas por Cobrar</h1>
            <p class="text-sm text-text-muted">Registro de abonos y seguimiento de carteras (Créditos).</p>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'ID Venta', 'sort' => 'sale_id'],
            ['label' => 'Total Crédito', 'sort' => 'total_amount'],
            ['label' => 'Abonado', 'sort' => 'paid_amount'],
            ['label' => 'Restante'],
            ['label' => 'Fecha Venc.', 'sort' => 'due_date'],
            ['label' => 'Estado']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($accounts as $account)
            @php
                $restante = $account->total_amount - $account->paid_amount;
            @endphp
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    #{{ str_pad((string)$account->sale_id, 8, '0', STR_PAD_LEFT) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text font-medium">
                    ${{ number_format($account->total_amount, 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-success font-medium">
                    ${{ number_format($account->paid_amount, 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-danger font-bold">
                    ${{ number_format($restante, 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text-muted">
                    {{ $account->due_date ? $account->due_date->format('d/m/Y') : '-' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right">
                    <button wire:click="openPaymentModal({{ $account->id }}, {{ $account->total_amount }}, {{ $account->paid_amount }})" class="bg-brand text-white text-xs px-3 py-1.5 rounded-lg hover:bg-brand-hover">
                        Abonar
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-text-muted">No hay cuentas por cobrar pendientes.</td>
            </tr>
        @endforelse

        <x-slot name="pagination">{{ $accounts->links() }}</x-slot>
    </x-ui.datatable>

    <!-- Modal de Abonos -->
    <x-ui.modal wire:model="showPaymentModal" title="Registrar Abono">
        @if($showPaymentModal)
        <div class="space-y-4">
            @error('payment') <p class="text-danger-soft text-sm">{{ $message }}</p> @enderror

            <div>
                <label class="block text-sm font-medium text-text">Monto restante a pagar</label>
                <div class="text-2xl font-black text-danger mt-1">${{ number_format($maxPayable, 2) }}</div>
            </div>

            <div class="grid grid-cols-2 gap-4 mt-4">
                <div>
                    <label class="block text-sm font-medium text-text">Monto del Abono <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" wire:model.live="paymentAmount" max="{{ $maxPayable }}" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand px-3 py-2 border">
                    @error('paymentAmount') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-text">Método de Pago <span class="text-danger">*</span></label>
                    <select wire:model="paymentMethod" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand px-3 py-2 border">
                        <option value="efectivo">Efectivo 💵</option>
                        <option value="tarjeta">Tarjeta 💳</option>
                        <option value="transferencia">Transferencia 📲</option>
                    </select>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" wire:click="$set('showPaymentModal', false)" class="px-4 py-2 bg-surface text-text border border-border rounded-lg text-sm font-medium">Cancelar</button>
                <button type="button" wire:click="processPayment" class="px-4 py-2 bg-brand text-white rounded-lg text-sm font-medium">Registrar Pago</button>
            </div>
        </div>
        @endif
    </x-ui.modal>
</div>
