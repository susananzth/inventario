<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Gestión de Combos</h1>
            <p class="text-sm text-text-muted">Agrupa variantes bajo un precio promocional único.</p>
        </div>
        <button wire:click="openModal" class="bg-brand text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-brand-hover">
            Nuevo Combo
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'SKU', 'sort' => 'sku'],
            ['label' => 'Nombre', 'sort' => 'name'],
            ['label' => 'Precio Combo', 'sort' => 'price'],
            ['label' => 'Estado', 'sort' => 'is_active']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($combos as $combo)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-text-muted">
                    {{ $combo->sku }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-text">
                    {{ $combo->name }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    ${{ number_format($combo->price, 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($combo->is_active)
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">ACTIVO</span>
                    @else
                        <span class="inline-flex rounded-full bg-danger-soft px-2 py-1 text-xs font-semibold text-danger border border-danger/20">INACTIVO</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                    <button wire:click="openModal({{ $combo->id }})" class="text-brand hover:text-brand-hover">Cargar/Editar</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-6 py-8 text-center text-text-muted">No hay combos registrados.</td></tr>
        @endforelse

        <x-slot name="pagination">{{ $combos->links() }}</x-slot>
    </x-ui.datatable>

    <x-ui.modal wire:model="showModal" title="{{ $editingId ? 'Editar Combo' : 'Nuevo Combo' }}">
        @if($showModal)
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.input wire:model="name" label="Nombre del Combo" placeholder="Cajita Feliz Feliz" />
                <x-ui.form.input wire:model="sku" label="SKU" placeholder="CB-001" />
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.input wire:model="price" type="number" step="0.01" label="Precio de Venta ($)" />
                <div class="flex items-center pt-8">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model="isActive" class="sr-only peer">
                        <div class="w-11 h-6 bg-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand"></div>
                        <span class="ml-3 text-sm font-medium text-text">Combo Activo</span>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-border mt-4">
                <h4 class="text-sm font-bold text-text mb-2">Composición del Combo</h4>
                
                @foreach($comboItems as $index => $item)
                <div class="flex gap-2 items-center mb-2" wire:key="combo-item-{{ $index }}">
                    <div class="flex-1">
                        <select wire:model="comboItems.{{ $index }}.variant_id" class="block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border">
                            <option value="">-- Seleccionar Variante --</option>
                            @foreach($variants as $v)
                                <option value="{{ $v->id }}">{{ $v->product->name }} ({{ $v->sku }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-1/4">
                        <input type="number" step="0.0001" placeholder="Cant." wire:model="comboItems.{{ $index }}.quantity" class="block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border text-center">
                    </div>
                </div>
                @endforeach
                <button type="button" wire:click="addEmptyItem" class="mt-2 text-xs font-bold text-brand hover:text-brand-hover">+ Añadir producto al combo</button>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 bg-surface text-text border border-border rounded-lg text-sm font-medium">Cancelar</button>
                <button type="button" wire:click="save" class="px-4 py-2 bg-brand text-white rounded-lg text-sm font-medium">Guardar Combo</button>
            </div>
        </div>
        @endif
    </x-ui.modal>
</div>
