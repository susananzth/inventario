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
            ['label' => 'SUNAT'],
            ['label' => 'Estado'],
['label' => 'Acciones']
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
                    {{ \App\Shared\Infrastructure\Support\MoneyFormatter::format($sale->total) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                    @php
                        $fiscal = match ($sale->fiscal_status) {
                            'accepted' => ['Aceptado', 'bg-success-soft text-success border-success/20'],
                            'observed' => ['Aceptado con observaciones', 'bg-success-soft text-success border-success/20'],
                            'pending' => ['Enviando', 'bg-warning-soft text-warning border-warning/20'],
                            'failed' => ['Sin enviar', 'bg-danger-soft text-danger border-danger/20'],
                            'rejected' => ['Rechazado', 'bg-danger-soft text-danger border-danger/20'],
                            'voided' => ['Anulado', 'bg-surface-muted text-text-muted border-border'],
                            default => null,
                        };
                    @endphp
                    @if ($fiscal)
                        <div class="flex flex-col items-center gap-1">
                            <span class="font-mono text-xs text-text">{{ $sale->fiscal_document_number }}</span>
                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold border {{ $fiscal[1] }}" title="{{ $sale->fiscal_errors }}">
                                {{ $fiscal[0] }}
                            </span>
                            @if (in_array($sale->fiscal_status, ['accepted', 'observed'], true))
                                <span class="flex gap-2 text-xs">
                                    <a href="{{ route('fiscal.sale-file', [$sale->id, 'xml']) }}" class="text-brand underline">XML</a>
                                    <a href="{{ route('fiscal.sale-file', [$sale->id, 'cdr']) }}" class="text-brand underline">CDR</a>
                                </span>
                            @elseif (in_array($sale->fiscal_status, ['failed', 'rejected', 'voided'], true))
                                <x-ui.button wire:click="retryFiscalEmission({{ $sale->id }})" variant="secondary" class="!px-2 !py-0.5 !text-xs">
                                    {{ $sale->fiscal_status === 'failed' ? 'Reintentar' : 'Emitir de nuevo' }}
                                </x-ui.button>
                            @endif
                        </div>
                    @else
                        <span class="text-xs text-text-muted">-</span>
                    @endif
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
                        <x-ui.button wire:click="openReturnModal({{ $sale->id }})" variant="secondary" class="!px-3 !py-1.5 !text-xs !bg-gray-800 dark:!bg-gray-200 !text-white dark:!text-gray-900 border-0">
                            Devolver
                        </x-ui.button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="px-6 py-8 text-center text-text-muted">No hay ventas registradas.</td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $sales->links() }}
        </x-slot>
    </x-ui.datatable>

    <!-- Modal de Devolución -->
    <x-ui.dialog wire:model="showReturnModal" title="Procesar Devolución de Venta" maxWidth="2xl">
        @if($showReturnModal && $selectedSale)
        <div class="space-y-4">
            <div class="bg-surface-muted p-4 rounded-xl border border-border">
                <p class="text-sm font-medium text-text">Ticket: #{{ str_pad((string)$selectedSale->id, 8, '0', STR_PAD_LEFT) }}</p>
            </div>
            
            @error('returnItems') <p class="text-danger-soft text-sm">{{ $message }}</p> @enderror

                        <div class="max-h-[50vh] overflow-y-auto border border-border rounded-xl">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-muted sticky top-0 border-b border-border z-10">
                        <tr>
                            <th class="px-4 py-2 text-xs font-bold text-text-muted">Producto</th>
                            <th class="px-4 py-2 text-xs font-bold text-text-muted w-32">Cant. Ext.</th>
                            <th class="px-4 py-2 text-xs font-bold text-text-muted">Destino</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($selectedSale->items as $item)
                        <tr class="hover:bg-surface-muted/50">
                            <td class="px-4 py-3">
                                <span class="block text-sm font-bold text-text">{{ $item->combo_id ? $item->combo->name : ($item->variant ? $item->variant->product->name : 'N/A') }}</span>
                                <span class="text-xs text-text-muted">Max: {{ (float) $item->quantity }} x $\{{ number_format($item->unit_price->toFloat(), 2) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.form.input type="number" step="0.0001" wire:model="returnItems.{{ $item->id }}.qty" max="{{ $returnItems[$item->id]['max'] }}" class="!py-1" />
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.form.select wire:model="returnItems.{{ $item->id }}.condition" class="!py-1 w-full min-w-[140px]">
                                    <option value="en_evaluacion">Evaluar</option>
                                    <option value="disponible">Estante</option>
                                    <option value="danado">Merma</option>
                                </x-ui.form.select>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-ui.form.textarea wire:model="returnReason" rows="2" label="Motivo Obligatorio" />

            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button variant="secondary" wire:click="$set('showReturnModal', false)">Cancelar</x-ui.button>
                <x-ui.button class="!bg-danger" wire:click="processReturn">Ejecutar Devolución</x-ui.button>
            </div>
        </div>
        @endif
    </x-ui.dialog>
</div>
