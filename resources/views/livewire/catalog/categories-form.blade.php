<div class="max-w-xl mx-auto">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">{{ $isEdit ? 'Editar Categoría' : 'Nueva Categoría' }}</h1>
    </div>

    <x-ui.form submit="save" class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
        <div class="space-y-6">
            <div>
                <label for="name" class="block text-sm font-medium text-text">Nombre</label>
                <input type="text" id="name" wire:model="name" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                @error('name') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="parent_id" class="block text-sm font-medium text-text">Categoría Padre (Opcional)</label>
                <select id="parent_id" wire:model="parent_id" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                    <option value="">-- Ninguna --</option>
                    @foreach($parents as $parent)
                        <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                    @endforeach
                </select>
                @error('parent_id') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="mt-8 flex items-center justify-between">
            <a href="{{ route('catalog.categories') }}" class="text-sm font-medium text-text-muted hover:text-text">Cancelar</a>
            <button type="submit" class="inline-flex justify-center rounded-md border border-transparent bg-brand py-2 px-6 text-sm font-medium text-white hover:bg-brand-hover focus:ring-2 focus:ring-brand">
                {{ $isEdit ? 'Actualizar' : 'Crear' }}
            </button>
        </div>
    </x-ui.form>
</div>
