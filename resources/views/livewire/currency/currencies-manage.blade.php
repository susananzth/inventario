<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Gestión de Monedas</h1>
        </div>
        <x-ui.button variant="primary" wire:click="openModal">
            Nueva Moneda
        </x-ui.button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'Código', 'sort' => 'code'],
            ['label' => 'Nombre', 'sort' => 'name'],
            ['label' => 'Símbolo', 'sort' => 'symbol'],
            ['label' => 'Base', 'sort' => 'is_base']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($currencies as $currency)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">{{ $currency->code }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text">{{ $currency->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text">{{ $currency->symbol }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($currency->is_base)
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success">Sí</span>
                    @else
                        <span class="inline-flex rounded-full bg-surface-muted px-2 py-1 text-xs font-semibold text-text-muted">No</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                    <x-ui.button variant="ghost" wire:click="openModal('{{ $currency->code }}')">Editar</x-ui.button>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-6 py-8 text-center text-text-muted">No hay monedas.</td></tr>
        @endforelse
        <x-slot name="pagination">{{ $currencies->links() }}</x-slot>
    </x-ui.datatable>

    <x-ui.dialog wire:model="showModal" title="{{ $editingId ? 'Editar Moneda' : 'Nueva Moneda' }}">
        @if($showModal)
        <div class="space-y-4">
            <x-ui.form.input wire:model="code" label="Código ISO (ej. USD)" maxlength="3" @if($editingId) disabled @endif />
            <x-ui.form.input wire:model="name" label="Nombre" />
            <x-ui.form.input wire:model="symbol" label="Símbolo" />
            
            <div class="flex items-center pt-2">
                <x-ui.form.checkbox wire:model="isBase" label="Es Moneda Base Nacional" />
            </div>

            <div class="mt-6 flex justify-end gap-3 pt-4">
                <x-ui.button variant="secondary" wire:click="$set('showModal', false)">Cancelar</x-ui.button>
                <x-ui.button variant="primary" wire:click="save">Guardar</x-ui.button>
            </div>
        </div>
        @endif
    </x-ui.dialog>
</div>
