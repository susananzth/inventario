<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Historial de Ventas</h1>
            <p class="text-sm text-text-muted">Listado histórico de comprobantes y estado de pagos.</p>
        </div>
    </div>

    <x-ui.datatable 
        :headers="[
            ['label' => 'ID Ticket', 'sort' => 'id'],
            ['label' => 'Fecha Transacción', 'sort' => 'created_at'],
            ['label' => 'Caja / Cajero'],
            ['label' => 'Condición'],
            ['label' => 'Total', 'sort' => 'total'],
            ['label' => 'Estado']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($sales as $sale)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    #{{ str_pad((string)$sale->id, 8, '0', STR_PAD_LEFT) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text">
                    {{ $sale->created_at->format('d/m/Y H:i') }}
                </td>
                <td class="px-6 py-4 text-sm text-text">
                    <div class="font-medium">{{ $sale->session->cashRegister->name ?? '-' }}</div>
                    <div class="text-xs text-text-muted mt-0.5">{{ $sale->user->name }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">
                    <span class="inline-flex rounded-full bg-surface-elevated px-2 py-1 text-xs font-semibold text-text border border-border uppercase">
                        {{ $sale->payment_condition }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-brand">
                    ${{ number_format($sale->total, 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">
                    @if($sale->status === 'completada')
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">COMPLETADA</span>
                    @else
                        <span class="inline-flex rounded-full bg-danger-soft px-2 py-1 text-xs font-semibold text-danger border border-danger/20">ANULADA</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right">
                    @if($sale->status === 'completada')
                        <button wire:click="openReturnModal({{ $sale->id }})" class="bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-900 px-3 py-1.5 rounded-lg text-xs hover:opacity-90 transition-opacity">
                            Devolver
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-6 py-8 text-center text-text-muted">No hay ventas registradas.</td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $sales->links() }}
        </x-slot>
    </x-ui.datatable>

    <!-- Modal de Devolución -->
    <x-ui.modal wire:model="showReturnModal" title="Procesar Devolución de Venta">
        @if($showReturnModal && $selectedSale)
        <div class="space-y-4">
            <div class="bg-surface-muted p-4 rounded-xl border border-border">
                <p class="text-sm font-medium text-text">Ticket: #{{ str_pad((string)$selectedSale->id, 8, '0', STR_PAD_LEFT) }}</p>
            </div>
            
            @error('returnItems') <p class="text-danger-soft text-sm">{{ $message }}</p> @enderror

            <div class="space-y-3">
                @foreach($selectedSale->items as $item)
                    <div class="grid grid-cols-12 gap-2 items-center bg-surface border border-border p-3 rounded-xl">
                        <div class="col-span-12 md:col-span-5">
                            <span class="block text-sm font-bold text-text">{{ $item->variant->product->name }}</span>
                            <span class="text-xs text-text-muted">Comprado: {{ (float) $item->quantity }} a ${{ (float)$item->unit_price }}</span>
                        </div>
                        <div class="col-span-6 md:col-span-3">
                            <label class="block text-xs font-medium text-text-muted">Cant. a devolver</label>
                            <input type="number" step="0.0001" wire:model="returnItems.{{ $item->id }}.qty" max="{{ $returnItems[$item->id]['max'] }}" class="block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-2 py-1.5 border">
                        </div>
                        <div class="col-span-6 md:col-span-4">
                            <label class="block text-xs font-medium text-text-muted">Destino Físico</label>
                            <select wire:model="returnItems.{{ $item->id }}.condition" class="block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-2 py-1.5 border">
                                <option value="en_evaluacion">En Evaluación (Almacén)</option>
                                <option value="disponible">A Estantería (Disponible)</option>
                                <option value="danado">A Merma (Dañado)</option>
                            </select>
                        </div>
                    </div>
                @endforeach
            </div>

            <div>
                <label class="block text-sm font-medium text-text">Motivo Obligatorio</label>
                <textarea wire:model="returnReason" rows="2" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border"></textarea>
                @error('returnReason') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" wire:click="$set('showReturnModal', false)" class="px-4 py-2 bg-surface text-text border border-border rounded-lg text-sm font-medium">Cancelar</button>
                <button type="button" wire:click="processReturn" class="px-4 py-2 bg-danger text-white rounded-lg text-sm font-medium">Ejecutar Devolución</button>
            </div>
        </div>
        @endif
    </x-ui.modal>
</div>
