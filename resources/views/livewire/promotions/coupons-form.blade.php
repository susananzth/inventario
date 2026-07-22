<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">{{ $editingId ? 'Editar Cupón' : 'Nuevo Cupón' }}</h1>
        </div>
        <x-ui.button variant="secondary" href="{{ route('promotions.coupons') }}">
            Volver
        </x-ui.button>
    </div>

    <div class="bg-surface-elevated rounded-xl border border-border p-6 shadow-sm">
        <div class="space-y-4">
            
            <div>
                <div class="flex gap-2 items-end">
                    <div class="flex-1">
                        <x-ui.form.input wire:model="code" label="Código del Cupón" class="font-mono uppercase tracking-widest text-lg" />
                    </div>
                    <x-ui.button variant="secondary" wire:click="generateCode" type="button" class="mb-1 !py-3">Generar</x-ui.button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.select wire:model="discountType" label="Tipo de Descuento">
                    <option value="fixed">Monto Fijo ($)</option>
                    <option value="percent">Porcentaje (%)</option>
                </x-ui.form.select>
                <x-ui.form.input wire:model="discountValue" type="number" step="0.01" label="Valor a descontar" />
            </div>

            <div class="grid grid-cols-2 gap-4 border-t border-border pt-4">
                <x-ui.form.input wire:model="minCartAmount" type="number" step="0.01" label="Monto Mínimo de Compra ($)" placeholder="0.00" />
                <x-ui.form.input wire:model="maxUses" type="number" step="1" label="Límite Total de Usos" placeholder="Dejar en blanco para ilimitado" />
            </div>

            <div class="grid grid-cols-1 gap-4">
                <x-ui.form.input wire:model="expiresAt" type="datetime-local" label="Fecha de Expiración" />
            </div>

            <div class="flex items-center pt-2">
                <x-ui.form.checkbox wire:model="isActive" label="Cupón Activo" />
            </div>

            <div class="mt-6 flex justify-end gap-3 border-t border-border pt-4">
                <x-ui.button variant="secondary" href="{{ route('promotions.coupons') }}">Cancelar</x-ui.button>
                <x-ui.button variant="primary" wire:click="save">Guardar Cupón</x-ui.button>
            </div>
        </div>
    </div>
</div>
