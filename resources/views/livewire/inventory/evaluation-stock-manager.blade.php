<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Cuarentena y Evaluación</h1>
            <p class="text-sm text-text-muted">Gestión de devoluciones pendientes de control de calidad.</p>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <svg class="w-5 h-5 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'Sucursal', 'sort' => 'branch_id'],
            ['label' => 'Producto (SKU)', 'sort' => 'variant_id'],
            ['label' => 'Cant. en Evaluación', 'sort' => 'qty'],
            ['label' => 'Acción']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        @forelse($evaluations as $eval)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-text">
                    {{ $eval->branch->name }}
                </td>
                <td class="px-6 py-4 text-sm text-text">
                    <span class="font-bold">{{ $eval->variant->product->name }}</span>
                    <span class="text-xs text-text-muted ml-2">({{ $eval->variant->sku }})</span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-warning">
                    {{ number_format($eval->qty, 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <button wire:click="openProcessModal({{ $eval->branch_id }}, {{ $eval->variant_id }}, {{ $eval->qty }}, '{{ addslashes($eval->variant->product->name) }}')" class="inline-flex items-center gap-1 bg-brand text-white text-xs px-3 py-1.5 rounded-lg hover:bg-brand-hover">
                        Reclasificar
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="px-6 py-8 text-center text-text-muted">No hay stock en evaluación pendiente.</td>
            </tr>
        @endforelse

        <x-slot name="pagination">{{ $evaluations->links() }}</x-slot>
    </x-ui.datatable>

    <!-- Modal de Reclasificación -->
    <x-ui.dialog wire:model="showModal" title="Reclasificar Stock de Evaluación">
        @if($showModal)
        <div class="space-y-4">
            <p class="text-sm text-text-muted">Producto a reclasificar: <strong class="text-text">{{ $selectedVariantName }}</strong></p>
            @error('process') <p class="text-danger-soft">{{ $message }}</p> @enderror

            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.input wire:model="quantity" type="number" step="0.0001" max="{{ $maxQuantity }}" label="Cantidad a procesar" />
                
                <x-ui.form.select wire:model="newCondition" label="Estado de Destino">
                    <option value="disponible">Aprobar - Regresar a Disponible</option>
                    <option value="danado">Rechazar - Mover a Dañado/Merma</option>
                </x-ui.form.select>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button variant="secondary" wire:click="$set('showModal', false)">Cancelar</x-ui.button>
                <x-ui.button variant="primary" wire:click="process">Procesar Control</x-ui.button>
            </div>
        </div>
        @endif
    </x-ui.dialog>
</div>
