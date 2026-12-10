<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">Categorías</h1>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'Nombre', 'sort' => 'name'],
            ['label' => 'Categoría Padre', 'sort' => 'parent_id'],
            ['label' => 'Acciones']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions">
            @if (auth()->user()?->hasPermissionTo('catalog.categories.create'))
                <a href="{{ route('catalog.categories.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-brand hover:bg-brand-hover">
                    Nueva Categoría
                </a>
            @endif
        </x-slot>

        @forelse($categories as $category)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 font-medium text-text">{{ $category->name }}</td>
                <td class="px-6 py-4 text-text-muted">{{ $category->parent?->name ?? '-' }}</td>
                <td class="px-6 py-4 space-x-2 text-sm font-medium">
                    @if (auth()->user()?->hasPermissionTo('catalog.categories.edit'))
                        <a href="{{ route('catalog.categories.edit', $category->id) }}" class="text-brand hover:text-brand-hover inline-block">Editar</a>
                    @endif
                    @if (auth()->user()?->hasPermissionTo('catalog.categories.delete'))
                        <button type="button" @click="$dispatch('open-confirm-modal', { title: 'Eliminar Categoría', message: '¿Eliminar {{ $category->name }}?', action: { method: 'deleteCategory', payload: {{ $category->id }} } })" class="text-danger hover:text-danger/90 bg-transparent border-0 cursor-pointer ml-2 hover:underline inline-block">
                            Eliminar
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="3" class="px-6 py-8 text-center text-text-muted">No se encontraron categorías</td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $categories->links() }}
        </x-slot>
    </x-ui.datatable>
    <x-ui.confirm-modal />
</div>
