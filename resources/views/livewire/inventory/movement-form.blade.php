<div class="max-w-2xl mx-auto">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">Ajuste Manual de Inventario</h1>
        <p class="text-sm text-text-muted">Despachos excepcionales, correcciones, registros de mermas e ingresos directos.</p>
    </div>

    <x-ui.form submit="save" class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
        <div class="space-y-6">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-text">Tipo de Movimiento <span class="text-danger">*</span></label>
                    <select wire:model="type" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border">
                        <option value="in">Entrada (+)</option>
                        <option value="out">Salida (-)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-text">Estado del Inventario <span class="text-danger">*</span></label>
                    <select wire:model="status" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border">
                        <option value="disponible">Vendible / Disponible</option>
                        <option value="danado">Dañado / Merma / No Vendible</option>
                        <option value="en_evaluacion">En Evaluación (Cuarentena)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-text">Sucursal / Almacén <span class="text-danger">*</span></label>
                    <select wire:model="branch_id" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border">
                        <option value="">-- Seleccionar --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    @error('branch_id') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-text">Producto Variante <span class="text-danger">*</span></label>
                    <select wire:model="variant_id" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border">
                        <option value="">-- Seleccionar SKU --</option>
                        @foreach($variants as $variant)
                            <option value="{{ $variant->id }}">{{ $variant->sku }} ({{ $variant->product->name }})</option>
                        @endforeach
                    </select>
                    @error('variant_id') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-text">Cantidad <span class="text-danger">*</span></label>
                <input type="number" step="0.0001" wire:model="quantity" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border">
                @error('quantity') <span class="text-danger text-xs mt-1 font-medium bg-danger-soft p-1 rounded inline-block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-text">Motivo o Justificación <span class="text-danger">*</span></label>
                <textarea wire:model="reason" rows="2" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border" placeholder="Ej. Ajuste por inventario físico, producto defectuoso..."></textarea>
                @error('reason') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

        </div>

        <div class="mt-8 flex justify-end gap-3">
            <button type="submit" class="inline-flex justify-center rounded-md border border-transparent bg-brand py-2 px-6 text-sm font-medium text-white hover:bg-brand-hover focus:ring-2 focus:ring-brand shadow-sm">
                Procesar Movimiento
            </button>
        </div>
    </x-ui.form>
</div>
