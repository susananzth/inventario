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

    <div class="bg-surface-elevated border border-border shadow-sm rounded-xl overflow-hidden">
        <table class="min-w-full divide-y divide-border">
            <thead class="bg-surface">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-text-muted uppercase tracking-wider">Sucursal</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-text-muted uppercase tracking-wider">Producto (SKU)</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-text-muted uppercase tracking-wider">Cant. en Evaluación</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-text-muted uppercase tracking-wider">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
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
            </tbody>
        </table>
    </div>

    <!-- Modal de Reclasificación -->
    <x-ui.modal wire:model="showModal" title="Reclasificar Stock de Evaluación">
        @if($showModal)
        <div class="space-y-4">
            <p class="text-sm text-text-muted">Producto a reclasificar: <strong class="text-text">{{ $selectedVariantName }}</strong></p>
            @error('process') <p class="text-danger-soft">{{ $message }}</p> @enderror

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-text">Cantidad a procesar</label>
                    <input type="number" step="0.0001" wire:model="quantity" max="{{ $maxQuantity }}" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand px-3 py-2 border">
                    @error('quantity') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-text">Estado de Destino</label>
                    <select wire:model="newCondition" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand px-3 py-2 border">
                        <option value="disponible">Aprobar - Regresar a Disponible</option>
                        <option value="danado">Rechazar - Mover a Dañado/Merma</option>
                    </select>
                    @error('newCondition') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 bg-surface text-text border border-border rounded-lg text-sm font-medium">Cancelar</button>
                <button type="button" wire:click="process" class="px-4 py-2 bg-brand text-white rounded-lg text-sm font-medium">Procesar Control</button>
            </div>
        </div>
        @endif
    </x-ui.modal>
</div>
