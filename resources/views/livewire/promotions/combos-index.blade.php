<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Gestión de Combos</h1>
            <p class="text-sm text-text-muted">Agrupa variantes bajo un precio promocional único.</p>
        </div>
        <x-ui.button variant="primary" href="{{ route('promotions.combos.create') }}" class="!px-4 !py-2 !rounded-lg !text-sm !font-medium">
            Nuevo Combo
        </x-ui.button>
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
            ['label' => 'Estado', 'sort' => 'is_active'],
            ['label' => 'Acción']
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
                    {{ \App\Shared\Infrastructure\Support\MoneyFormatter::format($combo->price) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($combo->is_active)
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">ACTIVO</span>
                    @else
                        <span class="inline-flex rounded-full bg-danger-soft px-2 py-1 text-xs font-semibold text-danger border border-danger/20">INACTIVO</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                    <a href="{{ route('promotions.combos.edit', $combo->id) }}" class="text-brand hover:text-brand-hover inline-block">Editar</a>
                    <button type="button" @click="$dispatch('open-confirm-modal', { title: 'Eliminar Combo', message: '¿Eliminar {{ addslashes($combo->name) }}?', action: { method: 'deleteCombo', payload: {{ $combo->id }} } })" class="text-danger hover:text-danger/90 bg-transparent border-0 cursor-pointer ml-2 hover:underline inline-block">Eliminar</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-6 py-8 text-center text-text-muted">No hay combos registrados.</td></tr>
        @endforelse

        <x-slot name="pagination">{{ $combos->links() }}</x-slot>
    </x-ui.datatable>
    <x-ui.confirm-modal />
</div>
