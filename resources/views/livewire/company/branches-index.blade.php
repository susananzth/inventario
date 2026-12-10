<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Sucursales y Almacenes</h1>
            <p class="text-sm text-text-muted">Gestiona los espacios físicos donde opera o almacena mercancía la empresa.</p>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'Nombre', 'sort' => 'name'],
            ['label' => 'Código Interno', 'sort' => 'code'],
            ['label' => 'Estado', 'sort' => 'is_active'],
            ['label' => 'Acciones']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions">
            @if (auth()->user()?->hasPermissionTo('company.branches.create'))
                <a href="{{ route('company.branches.create') }}" class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-brand hover:bg-brand-hover transition-all">
                    <svg class="w-4 h-4 mr-1.5 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Nueva Sucursal
                </a>
            @endif
        </x-slot>

        @forelse($branches as $branch)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 font-medium text-text whitespace-nowrap">
                    {{ $branch->name }}
                    @if($branch->address)
                        <div class="text-xs font-normal text-text-muted truncate max-w-[200px]" title="{{ $branch->address }}">
                            {{ $branch->address }}
                        </div>
                    @endif
                </td>
                <td class="px-6 py-4 text-text-muted whitespace-nowrap">
                    {{ $branch->code ?? '-' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <button 
                        wire:click="toggleStatus({{ $branch->id }})" 
                        @if(!auth()->user()?->hasPermissionTo('company.branches.edit')) disabled @endif
                        class="{{ $branch->is_active ? 'bg-success-soft text-success' : 'bg-surface-muted text-text-muted' }} inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold focus:outline-none transition-colors border-0 cursor-pointer"
                    >
                        {{ $branch->is_active ? 'Activo' : 'Inactivo' }}
                    </button>
                </td>
                <td class="px-6 py-4 space-x-2 whitespace-nowrap text-sm font-medium">
                    @if (auth()->user()?->hasPermissionTo('company.branches.edit'))
                        <a href="{{ route('company.branches.edit', $branch->id) }}" class="text-brand hover:text-brand-hover transition-colors inline-block">
                            Editar
                        </a>
                    @endif

                    @if (auth()->user()?->hasPermissionTo('company.branches.delete'))
                        <button 
                            type="button" 
                            @click="$dispatch('open-confirm-modal', {
                                title: 'Eliminar Sucursal',
                                message: '¿Estás seguro de que deseas eliminar la sucursal &quot;{{ $branch->name }}&quot;? Esta acción es destructiva.',
                                action: { method: 'deleteBranch', payload: {{ $branch->id }} }
                            })"
                            class="text-danger hover:text-danger/90 bg-transparent border-0 cursor-pointer ml-2 hover:underline inline-block"
                        >
                            Eliminar
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="px-6 py-8 text-center text-text-muted">
                    <div class="flex flex-col items-center justify-center">
                        <svg class="w-10 h-10 mb-2 opacity-40 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        <p class="font-medium">No se encontraron sucursales</p>
                    </div>
                </td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $branches->links() }}
        </x-slot>
    </x-ui.datatable>
    
    <x-ui.confirm-modal />
</div>
