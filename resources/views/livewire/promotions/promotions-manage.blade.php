<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Promociones Automáticas</h1>
            <p class="text-sm text-text-muted">Reglas de descuento aplicadas automáticamente en el carrito.</p>
        </div>
        <button wire:click="openModal" class="bg-brand text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-brand-hover">
            Nueva Promoción
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'Nombre', 'sort' => 'name'],
            ['label' => 'Descuento', 'sort' => 'discount_value'],
            ['label' => 'Apilable', 'sort' => 'is_stackable'],
            ['label' => 'Vigencia', 'sort' => 'start_date'],
            ['label' => 'Estado', 'sort' => 'is_active']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($promotions as $promo)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-text">
                    {{ $promo->name }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold {{ $promo->discount_type === 'percent' ? 'text-brand' : 'text-success' }}">
                    {{ $promo->discount_type === 'percent' ? $promo->discount_value.'%' : '$'.number_format($promo->discount_value, 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($promo->is_stackable)
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">SÍ</span>
                    @else
                        <span class="inline-flex rounded-full bg-warning-soft px-2 py-1 text-xs font-semibold text-warning border border-warning/20">NO (Excluyente)</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text-muted">
                    {{ $promo->start_date->format('d/m/Y') }} - {{ $promo->end_date->format('d/m/Y') }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($promo->is_active && $promo->end_date >= now())
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">VIGENTE</span>
                    @else
                        <span class="inline-flex rounded-full bg-danger-soft px-2 py-1 text-xs font-semibold text-danger border border-danger/20">INACTIVA</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                    <button wire:click="openModal({{ $promo->id }})" class="text-brand hover:text-brand-hover">Editar</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-6 py-8 text-center text-text-muted">No hay promociones registradas.</td></tr>
        @endforelse

        <x-slot name="pagination">{{ $promotions->links() }}</x-slot>
    </x-ui.datatable>

    <x-ui.modal wire:model="showModal" title="{{ $editingId ? 'Editar Promoción' : 'Nueva Promoción' }}">
        @if($showModal)
        <div class="space-y-4">
            <x-ui.form.input wire:model="name" label="Nombre de Promoción" placeholder="Ej. Black Friday Venta Mayorista" />
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-text mb-1">Tipo de Descuento</label>
                    <select wire:model="discountType" class="block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border">
                        <option value="percent">Porcentaje (%)</option>
                        <option value="fixed">Monto Fijo ($)</option>
                    </select>
                </div>
                <x-ui.form.input wire:model="discountValue" type="number" step="0.01" label="Valor a descontar" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <x-ui.form.input wire:model="minCartAmount" type="number" step="1" label="Condición: Monto Mínimo de Ticket ($)" placeholder="Opcional. Ej. 1000" />
                <div class="flex flex-col justify-end">
                    <label class="relative inline-flex items-center cursor-pointer mb-2">
                        <input type="checkbox" wire:model="isStackable" class="sr-only peer">
                        <div class="w-11 h-6 bg-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-warning"></div>
                        <span class="ml-3 text-sm font-medium text-text">Es Apilable</span>
                    </label>
                    <span class="text-[10px] text-text-muted ml-14">Determina si puede sumar descuentos con otras reglas.</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 border-t border-border pt-4">
                <x-ui.form.input wire:model="startDate" type="datetime-local" label="Fecha Inicio" />
                <x-ui.form.input wire:model="endDate" type="datetime-local" label="Fecha Fin" />
            </div>

            <div class="flex items-center pt-2">
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" wire:model="isActive" class="sr-only peer">
                    <div class="w-11 h-6 bg-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-success"></div>
                    <span class="ml-3 text-sm font-medium text-text">Promoción Activa</span>
                </label>
            </div>

            <div class="mt-6 flex justify-end gap-3 border-t border-border pt-4">
                <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 bg-surface text-text border border-border rounded-lg text-sm font-medium">Cancelar</button>
                <button type="button" wire:click="save" class="px-4 py-2 bg-brand text-white rounded-lg text-sm font-medium">Guardar Promoción</button>
            </div>
        </div>
        @endif
    </x-ui.modal>
</div>
