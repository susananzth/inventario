<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Roles y Permisos</h1>
            <p class="text-sm text-text-muted">Gestiona los perfiles de acceso y permisos de seguridad del personal.</p>
        </div>
    </div>

    <!-- Mensajes de Estado Flashes -->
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

    <!-- Datatable Component -->
    <x-ui.datatable 
        :headers="[
            ['label' => 'Nombre', 'sort' => 'name'],
            ['label' => 'Identificador (Slug)', 'sort' => 'slug'],
            ['label' => 'Tipo', 'sort' => 'is_system'],
            ['label' => 'Acciones']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions">
            @if (auth()->user()?->hasPermissionTo('identity.roles.create'))
                <a href="{{ route('identity.roles.create') }}" class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-brand hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand transition-all cursor-pointer">
                    <svg class="w-4 h-4 mr-1.5 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Nuevo Rol
                </a>
            @endif
        </x-slot>

        @forelse($roles as $role)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 font-medium text-text whitespace-nowrap">
                    {{ $role->name }}
                </td>
                <td class="px-6 py-4 text-text-muted whitespace-nowrap">
                    <code class="px-2 py-1 bg-surface-muted rounded text-xs">{{ $role->slug }}</code>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($role->is_system)
                        <span class="inline-flex items-center rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand">
                            Sistema
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-accent-soft px-2.5 py-0.5 text-xs font-semibold text-text-muted">
                            Personalizado
                        </span>
                    @endif
                </td>
                <td class="px-6 py-4 space-x-2 whitespace-nowrap text-sm font-medium">
                    @if (auth()->user()?->hasPermissionTo('identity.roles.edit'))
                        <a href="{{ route('identity.roles.edit', $role->id) }}" class="text-brand hover:text-brand-hover transition-colors">
                            Editar
                        </a>
                    @endif

                    @if (auth()->user()?->hasPermissionTo('identity.roles.delete') && !$role->is_system)
                        <button 
                            type="button" 
                            @click="$dispatch('open-confirm-modal', {
                                title: 'Eliminar Rol',
                                message: '¿Estás seguro de que deseas eliminar el rol &quot;{{ $role->name }}&quot;? Esta acción no se puede deshacer.',
                                action: { method: 'deleteRole', payload: {{ $role->id }} }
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
                        <svg class="w-10 h-10 mb-2 opacity-40 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <p class="font-medium">No se encontraron roles</p>
                        <p class="text-xs">Prueba ajustando los términos de búsqueda</p>
                    </div>
                </td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $roles->links() }}
        </x-slot>
    </x-ui.datatable>

    <x-ui.confirm-modal />
</div>
