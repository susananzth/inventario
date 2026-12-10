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
                $restante = $account->total_amount->toFloat() - $account->paid_amount->toFloat();
            @endphp
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    #{{ str_pad((string)$account->sale_id, 8, '0', STR_PAD_LEFT) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text font-medium">
                    {{ \App\Shared\Infrastructure\Support\MoneyFormatter::format($account->total_amount) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-success font-medium">
                    {{ \App\Shared\Infrastructure\Support\MoneyFormatter::format($account->paid_amount) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-danger font-bold">
                    {{ \App\Shared\Infrastructure\Support\MoneyFormatter::formatFloat((float) $restante) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text-muted">
                    {{ $account->due_date ? $account->due_date->format('d/m/Y') : '-' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right">
                    <x-ui.button wire:click="openPaymentModal({{ $account->id }}, {{ $account->total_amount->toFloat() }}, {{ $account->paid_amount->toFloat() }})" variant="primary" class="!px-3 !py-1.5 !text-xs">
                        Abonar
                    </x-ui.button>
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
    <x-ui.dialog wire:model="showPaymentModal" title="Registrar Abono">
        @if($showPaymentModal)
        <div class="space-y-4">
            @error('payment') <div class="bg-danger-soft text-danger p-3 rounded-xl text-sm">{{ $message }}</div> @enderror

            <div>
                <label class="block text-sm font-medium text-text">Monto restante a pagar</label>
                <div class="text-2xl font-black text-danger mt-1">{{ \App\Shared\Infrastructure\Support\MoneyFormatter::formatFloat((float) $maxPayable) }}</div>
            </div>

            <div class="grid grid-cols-2 gap-4 mt-4">
                <x-ui.form.input type="number" step="0.01" wire:model.live="paymentAmount" max="{{ $maxPayable }}" label="Monto del Abono *" />

                <x-ui.form.select wire:model="paymentMethod" label="Método de Pago *">
                    <option value="efectivo">Efectivo 💵</option>
                    <option value="tarjeta">Tarjeta 💳</option>
                    <option value="transferencia">Transferencia 📲</option>
                </x-ui.form.select>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button variant="secondary" wire:click="$set('showPaymentModal', false)">Cancelar</x-ui.button>
                <x-ui.button variant="primary" wire:click="processPayment">Registrar Pago</x-ui.button>
            </div>
        </div>
        @endif
    </x-ui.dialog>
</div>
