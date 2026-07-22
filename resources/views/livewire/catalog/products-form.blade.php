<div class="max-w-4xl mx-auto pb-12">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">{{ $isEdit ? 'Editar Producto' : 'Nuevo Producto' }}</h1>
    </div>

    <x-ui.form submit="save" class="space-y-8">
        
        <!-- General Information -->
        <div class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
            <h2 class="text-sm font-semibold text-text border-b border-border w-full pb-2 mb-4">Información General</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="sm:col-span-2">
                    <x-ui.form.input wire:model="name" label="Nombre del Producto *" />
                </div>

                <div class="sm:col-span-2">
                    <x-ui.form.textarea wire:model="description" rows="3" label="Descripción"></x-ui.form.textarea>
                </div>

                <div>
                    <x-ui.form.input wire:model="brand" label="Marca" />
                </div>

                <div>
                    <x-ui.form.select wire:model="category_id" label="Categoría">
                        <option value="">-- Sin categoría --</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </x-ui.form.select>
                </div>
            </div>
        </div>

        <!-- Variants Information -->
        <div class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
            <h2 class="text-sm font-semibold text-text border-b border-border w-full pb-2 mb-4">Stock Keeping Unit (Variante Principal)</h2>
            <p class="text-xs text-text-muted mb-4">Si dejas el SKU vacío, se generará uno aleatorio automáticamente (Variante implícita).</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <x-ui.form.input wire:model="sku" label="SKU Principal" placeholder="Ej. CAM-ROJ-01" />
                </div>

                <div>
                    <x-ui.form.input wire:model="barcode" label="Código de Barras (UPC/EAN)" />
                </div>
            </div>
        </div>

        <!-- Units & Conversions -->
        <div class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
            <h2 class="text-sm font-semibold text-text border-b border-border w-full pb-2 mb-4">Unidades de Medida</h2>
            
            <div class="mb-6 w-full sm:w-1/2">
                <x-ui.form.select wire:model="base_unit_id" label="Unidad Base *">
                    <option value="">-- Seleccionar Unidad Base --</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->short_name }})</option>
                    @endforeach
                </x-ui.form.select>
            </div>

            <div class="border-t border-border pt-4">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-medium text-text">Conversiones y Empaques (Opcional)</h3>
                    <button type="button" wire:click="addProductUnit" class="text-sm font-medium text-brand hover:text-brand-hover bg-transparent border-0 cursor-pointer">
                        + Añadir Empaque
                    </button>
                </div>

                @foreach($product_units as $index => $pu)
                    <div class="flex items-end gap-4 mb-4" wire:key="pu-{{ $index }}">
                        <div class="flex-1">
                            <x-ui.form.select wire:model="product_units.{{ $index }}.unit_id" label="Unidad Alterna">
                                <option value="">-- Seleccionar --</option>
                                @foreach($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </x-ui.form.select>
                        </div>
                        <div class="flex-1">
                            <x-ui.form.input type="number" step="0.0001" wire:model="product_units.{{ $index }}.conversion_factor" label="Equivale a (Factor de conversión)" />
                        </div>
                        <button type="button" wire:click="removeProductUnit({{ $index }})" class="p-2 text-danger hover:bg-danger-soft rounded-lg mb-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4">
            <x-ui.button href="{{ route('catalog.products') }}" variant="secondary">Cancelar</x-ui.button>
            <x-ui.button type="submit" variant="primary">
                {{ $isEdit ? 'Guardar Cambios' : 'Registrar Producto' }}
            </x-ui.button>
        </div>
    </x-ui.form>
</div>
