<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Unidades de Medida</h1>
            <p class="text-sm text-text-muted">Gestiona las unidades base y de empaque.</p>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="rounded-lg bg-danger-soft p-4 text-sm text-text border border-danger/30 flex items-center gap-2">
            <svg class="w-5 h-5 text-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'Nombre', 'sort' => 'name'],
            ['label' => 'Abreviatura', 'sort' => 'short_name'],
            ['label' => 'Acciones']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions">
            @if (auth()->user()?->hasPermissionTo('catalog.units.create'))
                <a href="{{ route('catalog.units.create') }}" class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-brand hover:bg-brand-hover">
                    <svg class="w-4 h-4 mr-1.5 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Nueva Unidad
                </a>
            @endif
        </x-slot>

        @forelse($units as $unit)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 font-medium text-text whitespace-nowrap">{{ $unit->name }}</td>
                <td class="px-6 py-4 text-text-muted whitespace-nowrap">{{ $unit->short_name }}</td>
                <td class="px-6 py-4 space-x-2 whitespace-nowrap text-sm font-medium">
                    @if (auth()->user()?->hasPermissionTo('catalog.units.edit'))
                        <a href="{{ route('catalog.units.edit', $unit->id) }}" class="text-brand hover:text-brand-hover inline-block">Editar</a>
                    @endif
                    @if (auth()->user()?->hasPermissionTo('catalog.units.delete'))
                        <button type="button" @click="$dispatch('open-confirm-modal', { title: 'Eliminar Unidad', message: '¿Eliminar \'{{ $unit->name }}\'?', action: { method: 'deleteUnit', payload: {{ $unit->id }} } })" class="text-danger hover:text-danger/90 bg-transparent border-0 cursor-pointer ml-2 hover:underline inline-block">
                            Eliminar
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="3" class="px-6 py-8 text-center text-text-muted">No se encontraron unidades</td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $units->links() }}
        </x-slot>
    </x-ui.datatable>
    <x-ui.confirm-modal />
</div>
