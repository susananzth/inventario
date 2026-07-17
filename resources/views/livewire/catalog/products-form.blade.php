<div class="max-w-4xl mx-auto pb-12">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">{{ $isEdit ? 'Editar Producto' : 'Nuevo Producto' }}</h1>
    </div>

    <x-ui.form submit="save" class="space-y-8">
        
        <!-- General Information -->
        <fieldset class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
            <legend class="text-sm font-semibold text-text border-b border-border w-full pb-2 mb-4">Información General</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-medium text-text">Nombre del Producto <span class="text-danger">*</span></label>
                    <input type="text" id="name" wire:model="name" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                    @error('name') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="description" class="block text-sm font-medium text-text">Descripción</label>
                    <textarea id="description" wire:model="description" rows="3" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border"></textarea>
                    @error('description') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="brand" class="block text-sm font-medium text-text">Marca</label>
                    <input type="text" id="brand" wire:model="brand" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                    @error('brand') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="category_id" class="block text-sm font-medium text-text">Categoría</label>
                    <select id="category_id" wire:model="category_id" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                        <option value="">-- Sin categoría --</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>
            </div>
        </fieldset>

        <!-- Variants Information -->
        <fieldset class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
            <legend class="text-sm font-semibold text-text border-b border-border w-full pb-2 mb-4">Stock Keeping Unit (Variante Principal)</legend>
            <p class="text-xs text-text-muted mb-4">Si dejas el SKU vacío, se generará uno aleatorio automáticamente (Variante implícita).</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="sku" class="block text-sm font-medium text-text">SKU Principal</label>
                    <input type="text" id="sku" wire:model="sku" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border" placeholder="Ej. CAM-ROJ-01">
                    @error('sku') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="barcode" class="block text-sm font-medium text-text">Código de Barras (UPC/EAN)</label>
                    <input type="text" id="barcode" wire:model="barcode" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                    @error('barcode') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>
            </div>
        </fieldset>

        <!-- Units & Conversions -->
        <fieldset class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
            <legend class="text-sm font-semibold text-text border-b border-border w-full pb-2 mb-4">Unidades de Medida</legend>
            
            <div class="mb-6">
                <label for="base_unit_id" class="block text-sm font-medium text-text">Unidad Base <span class="text-danger">*</span></label>
                <select id="base_unit_id" wire:model="base_unit_id" class="mt-1 block w-full sm:w-1/2 rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                    <option value="">-- Seleccionar Unidad Base --</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->short_name }})</option>
                    @endforeach
                </select>
                @error('base_unit_id') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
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
                            <label class="block text-xs font-medium text-text-muted">Unidad Alterna</label>
                            <select wire:model="product_units.{{ $index }}.unit_id" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm sm:text-sm px-3 py-2 border">
                                <option value="">-- Seleccionar --</option>
                                @foreach($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            @error("product_units.$index.unit_id") <span class="text-danger text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div class="flex-1">
                            <label class="block text-xs font-medium text-text-muted">Equivale a (Factor de conversión)</label>
                            <input type="number" step="0.0001" wire:model="product_units.{{ $index }}.conversion_factor" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm sm:text-sm px-3 py-2 border">
                            @error("product_units.$index.conversion_factor") <span class="text-danger text-xs">{{ $message }}</span> @enderror
                        </div>
                        <button type="button" wire:click="removeProductUnit({{ $index }})" class="p-2 text-danger hover:bg-danger-soft rounded-lg mb-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                @endforeach
            </div>
        </fieldset>

        <div class="flex justify-end gap-3 pt-4">
            <a href="{{ route('catalog.products') }}" class="inline-flex justify-center rounded-md border border-border bg-surface py-2 px-6 text-sm font-medium text-text shadow-sm hover:bg-surface-elevated">
                Cancelar
            </a>
            <button type="submit" class="inline-flex justify-center rounded-md border border-transparent bg-brand py-2 px-6 text-sm font-medium text-white hover:bg-brand-hover focus:ring-2 focus:ring-brand shadow-sm">
                {{ $isEdit ? 'Guardar Cambios' : 'Registrar Producto' }}
            </button>
        </div>
    </x-ui.form>
</div>
