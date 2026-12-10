<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">{{ $editingId ? 'Editar Promoción' : 'Nueva Promoción' }}</h1>
        </div>
        <x-ui.button variant="secondary" href="{{ route('promotions.auto') }}">
            Volver
        </x-ui.button>
    </div>

    <div class="bg-surface-elevated rounded-xl border border-border p-6 shadow-sm">
        <div class="space-y-4">
            <x-ui.form.input wire:model="name" label="Nombre de Promoción" placeholder="Ej. Black Friday Venta Mayorista" />
            
            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.select wire:model="discountType" label="Tipo de Descuento">
                    <option value="percent">Porcentaje (%)</option>
                    <option value="fixed">Monto Fijo ($)</option>
                </x-ui.form.select>
                <x-ui.form.input wire:model="discountValue" type="number" step="0.01" label="Valor a descontar" />
            </div>

            <div class="grid grid-cols-2 gap-4 border-t border-border pt-4">
                <x-ui.form.input wire:model="startDate" type="datetime-local" label="Fecha Inicio" />
                <x-ui.form.input wire:model="endDate" type="datetime-local" label="Fecha Fin" />
            </div>
            
            <div class="grid grid-cols-1 gap-4 border-t border-border pt-4">
                <x-ui.form.input wire:model="minCartAmount" type="number" step="0.01" label="Monto Mínimo de Compra en el carrito ($)" />
            </div>

            <div class="flex items-center pt-2 gap-8 border-t border-border mt-4">
                <x-ui.form.checkbox wire:model="isActive" label="Promoción Activa" />
                <x-ui.form.checkbox wire:model="isStackable" label="Es Apilable" />
            </div>

            <div class="mt-6 flex justify-end gap-3 border-t border-border pt-4">
                <x-ui.button variant="secondary" href="{{ route('promotions.auto') }}">Cancelar</x-ui.button>
                <x-ui.button variant="primary" wire:click="save">Guardar Promoción</x-ui.button>
            </div>
        </div>
    </div>
</div>
