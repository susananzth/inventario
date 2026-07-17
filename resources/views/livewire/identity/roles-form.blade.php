<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">
                {{ $isEdit ? 'Editar Rol' : 'Nuevo Rol' }}
            </h1>
            <p class="text-sm text-text-muted">
                {{ $isEdit ? 'Modifica los detalles y permisos del rol existente.' : 'Crea un nuevo rol de acceso personalizado para el sistema.' }}
            </p>
        </div>
    </div>

    <div class="bg-surface-elevated rounded-xl ring-1 ring-border p-6 shadow-sm">
        <x-ui.form submit="save">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-text">
                        Nombre del Rol
                    </label>
                    <input 
                        id="name" 
                        type="text" 
                        wire:model="name" 
                        required 
                        placeholder="Ej. Coordinador de Ventas"
                        class="mt-1 block w-full px-3 py-2 border border-border rounded-lg ring-1 ring-border focus:outline-none focus:ring-2 focus:ring-brand bg-surface-elevated text-text text-sm {{ $errors->has('name') ? 'border-danger ring-danger' : '' }}"
                    >
                    @error('name')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="slug" class="block text-sm font-medium text-text">
                        Identificador (Slug)
                    </label>
                    <input 
                        id="slug" 
                        type="text" 
                        wire:model="slug" 
                        required 
                        placeholder="ej-coordinador-ventas"
                        {{ ($isEdit && $role?->is_system) ? 'disabled' : '' }}
                        class="mt-1 block w-full px-3 py-2 border border-border rounded-lg ring-1 ring-border focus:outline-none focus:ring-2 focus:ring-brand bg-surface-elevated text-text text-sm disabled:bg-surface-muted disabled:text-text-muted {{ $errors->has('slug') ? 'border-danger ring-danger' : '' }}"
                    >
                    @if($isEdit && $role?->is_system)
                        <p class="mt-1 text-xs text-brand font-medium">Este es un rol del sistema. El identificador técnico no se puede modificar.</p>
                    @endif
                    @error('slug')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Panel de Permisos -->
            <div class="border-t border-border pt-6">
                <h3 class="text-lg font-semibold text-text mb-4">Matriz de Permisos</h3>
                
                <div class="space-y-6">
                    @forelse($permissionsByModule as $module => $modulePermissions)
                        <div class="bg-surface-muted rounded-xl p-6 ring-1 ring-border">
                            <h4 class="text-sm font-bold text-text uppercase tracking-wide mb-4 border-b border-border pb-2">
                                Módulo: {{ $module }}
                            </h4>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                @foreach($modulePermissions as $permission)
                                    <label class="relative flex items-start p-3 bg-surface-elevated rounded-lg border border-border hover:bg-surface-muted transition-colors cursor-pointer select-none">
                                        <div class="flex items-center h-5">
                                            <input 
                                                type="checkbox" 
                                                id="permission-{{ $permission->id }}"
                                                value="{{ $permission->id }}" 
                                                wire:model="selectedPermissionIds"
                                                class="h-4 w-4 text-brand border-border rounded focus:ring-brand"
                                            >
                                        </div>
                                        <div class="ml-3 text-sm">
                                            <span class="font-medium text-text block">{{ $permission->label }}</span>
                                            <span class="text-xs text-text-muted block font-mono">{{ $permission->key }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-text-muted">No hay permisos registrados en el sistema. Ejecuta el PermissionsSeeder primero.</p>
                    @endforelse
                </div>
                @error('selectedPermissionIds')
                    <p class="mt-2 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <!-- Botones de Acción -->
            <div class="flex items-center justify-end gap-3 border-t border-border pt-6">
                <a href="{{ route('identity.roles') }}" class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-text border border-border bg-surface-elevated hover:bg-surface-muted transition-all">
                    Cancelar
                </a>
                <button 
                    type="submit" 
                    class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-brand hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand transition-all cursor-pointer"
                >
                    {{ $isEdit ? 'Actualizar Rol' : 'Crear Rol' }}
                </button>
            </div>
        </x-ui.form>
    </div>
</div>
