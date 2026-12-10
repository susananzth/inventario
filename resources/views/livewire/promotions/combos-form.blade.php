<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">{{ $editingId ? 'Editar Combo' : 'Nuevo Combo' }}</h1>
        </div>
        <x-ui.button variant="secondary" href="{{ route('promotions.combos') }}">
            Volver
        </x-ui.button>
    </div>

    <div class="bg-surface-elevated rounded-xl border border-border p-6 shadow-sm">
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.input wire:model="name" label="Nombre del Combo" placeholder="Cajita Feliz" />
                <x-ui.form.input wire:model="sku" label="SKU" placeholder="CB-001" />
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.input wire:model="price" type="number" step="0.01" label="Precio de Venta ($)" />
                <div class="flex items-center pt-8">
                    <x-ui.form.checkbox wire:model="isActive" label="Combo Activo" />
                </div>
            </div>

            <div class="pt-4 border-t border-border mt-4">
                <h4 class="text-sm font-bold text-text mb-2">Composición del Combo</h4>
                
                @foreach($comboItems as $index => $item)
                <div class="flex gap-2 items-center mb-2" wire:key="combo-item-{{ $index }}">
                    <div class="flex-1">
                        <x-ui.form.select wire:model="comboItems.{{ $index }}.variant_id">
                            <option value="">-- Seleccionar Variante --</option>
                            @foreach($variants as $v)
                                <option value="{{ $v->id }}">{{ $v->product->name }} ({{ $v->sku }})</option>
                            @endforeach
                        </x-ui.form.select>
                    </div>
                    <div class="w-1/4">
                        <x-ui.form.input type="number" step="0.0001" placeholder="Cant." wire:model="comboItems.{{ $index }}.quantity" class="text-center" />
                    </div>
                </div>
                @endforeach
                <x-ui.button variant="ghost" wire:click="addEmptyItem" class="mt-2 text-xs font-bold text-brand hover:text-brand-hover">+ Añadir producto al combo</x-ui.button>
            </div>

            <div class="mt-6 flex justify-end gap-3 pt-4 border-t border-border">
                <x-ui.button variant="secondary" href="{{ route('promotions.combos') }}">Cancelar</x-ui.button>
                <x-ui.button variant="primary" wire:click="save">Guardar Combo</x-ui.button>
            </div>
        </div>
    </div>
</div>
