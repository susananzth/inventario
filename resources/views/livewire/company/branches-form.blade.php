<div class="max-w-2xl mx-auto">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">
            {{ $isEdit ? 'Editar Sucursal' : 'Nueva Sucursal' }}
        </h1>
        <p class="text-sm text-text-muted">
            Completa los detalles de este almacén o sucursal.
        </p>
    </div>

    <x-ui.form submit="save" class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
        <div class="space-y-6">
            <div>
                <label for="name" class="block text-sm font-medium text-text">Nombre de la Sucursal <span class="text-danger">*</span></label>
                <input type="text" id="name" wire:model="name" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border" autofocus>
                @error('name') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="code" class="block text-sm font-medium text-text">Código Interno (Opcional)</label>
                <input type="text" id="code" wire:model="code" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                @error('code') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="address" class="block text-sm font-medium text-text">Dirección Física (Opcional)</label>
                <textarea id="address" wire:model="address" rows="3" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border"></textarea>
                @error('address') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="flex items-center">
                <input id="is_active" wire:model="is_active" type="checkbox" class="h-4 w-4 rounded border-border text-brand focus:ring-brand">
                <label for="is_active" class="ml-2 block text-sm font-medium text-text">
                    Sucursal Activa
                </label>
            </div>
            @error('is_active') <span class="block text-danger text-xs mt-1">{{ $message }}</span> @enderror
        </div>

        <div class="mt-8 flex items-center justify-between">
            <a href="{{ route('company.branches') }}" class="text-sm font-medium text-text-muted hover:text-text transition-colors">
                Cancelar
            </a>
            <button type="submit" class="inline-flex justify-center rounded-md border border-transparent bg-brand py-2 px-6 text-sm font-medium text-white shadow-sm hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
                {{ $isEdit ? 'Actualizar Sucursal' : 'Crear Sucursal' }}
            </button>
        </div>
    </x-ui.form>
</div>
