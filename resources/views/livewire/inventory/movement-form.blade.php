<div class="max-w-2xl mx-auto">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">Ajuste Manual de Inventario</h1>
        <p class="text-sm text-text-muted">Despachos excepcionales, correcciones, registros de mermas e ingresos directos.</p>
    </div>

    <x-ui.form submit="save" class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
        <div class="space-y-6">
            
            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.select wire:model="type" label="Tipo de Movimiento *">
                    <option value="in">Entrada (+)</option>
                    <option value="out">Salida (-)</option>
                </x-ui.form.select>
                
                <x-ui.form.select wire:model="status" label="Estado del Inventario *">
                    <option value="disponible">Vendible / Disponible</option>
                    <option value="danado">Dañado / Merma / No Vendible</option>
                    <option value="en_evaluacion">En Evaluación (Cuarentena)</option>
                </x-ui.form.select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.select wire:model="branch_id" label="Sucursal / Almacén *">
                    <option value="">-- Seleccionar --</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </x-ui.form.select>
                
                <x-ui.form.select wire:model="variant_id" label="Producto Variante *">
                    <option value="">-- Seleccionar SKU --</option>
                    @foreach($variants as $variant)
                        <option value="{{ $variant->id }}">{{ $variant->sku }} ({{ $variant->product->name }})</option>
                    @endforeach
                </x-ui.form.select>
            </div>

            <x-ui.form.input type="number" step="0.0001" wire:model="quantity" label="Cantidad *" />

            <x-ui.form.textarea wire:model="reason" rows="2" label="Motivo o Justificación *" placeholder="Ej. Ajuste por inventario físico, producto defectuoso..." />

        </div>

        <div class="mt-8 flex justify-end gap-3">
            <x-ui.button type="submit" variant="primary">
                Procesar Movimiento
            </x-ui.button>
        </div>
    </x-ui.form>
</div>
