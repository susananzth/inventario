<div class="max-w-2xl mx-auto">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">Asignar Sucursales</h1>
        <p class="text-sm text-text-muted">
            Delimita el alcance de inventario y ventas para el usuario: <strong class="text-text">{{ $user->name }}</strong>
        </p>
    </div>

    <x-ui.form submit="save" class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
        <fieldset>
            <legend class="text-base font-semibold text-text mb-4">Múltiples sucursales permitidas</legend>
            <div class="space-y-4">
                @foreach($branches as $branch)
                    <div class="relative flex items-start">
                        <div class="flex h-6 items-center">
                            <input 
                                id="branch-{{ $branch->id }}" 
                                type="checkbox" 
                                value="{{ $branch->id }}" 
                                wire:model="selectedBranchIds"
                                class="h-4 w-4 rounded border-border text-brand focus:ring-brand"
                            >
                        </div>
                        <div class="ml-3 text-sm leading-6">
                            <label for="branch-{{ $branch->id }}" class="font-medium text-text select-none cursor-pointer">
                                {{ $branch->name }}
                                @if(!$branch->is_active)
                                    <span class="inline-flex items-center ml-2 rounded-full bg-surface-muted px-2 py-0.5 text-xs font-medium text-text-muted">
                                        Inactiva
                                    </span>
                                @endif
                            </label>
                            @if($branch->code || $branch->address)
                                <p class="text-text-muted cursor-pointer" onclick="document.getElementById('branch-{{ $branch->id }}').click()">
                                    {{ $branch->code ? '[' . $branch->code . '] ' : '' }} 
                                    {{ $branch->address }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @error('selectedBranchIds') <span class="block text-danger text-xs mt-2">{{ $message }}</span> @enderror
        </fieldset>

        <div class="mt-8 flex items-center justify-between">
            <a href="javascript:history.back()" class="text-sm font-medium text-text-muted hover:text-text transition-colors">
                Cancelar
            </a>
            <button type="submit" class="inline-flex justify-center rounded-md border border-transparent bg-brand py-2 px-6 text-sm font-medium text-white shadow-sm hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
                Guardar Accesos
            </button>
        </div>
    </x-ui.form>
</div>
