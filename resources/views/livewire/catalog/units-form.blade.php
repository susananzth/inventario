<div class="max-w-xl mx-auto">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">{{ $isEdit ? 'Editar Unidad' : 'Nueva Unidad' }}</h1>
    </div>

    <x-ui.form submit="save" class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
        <div class="space-y-6">
            <x-ui.form.input wire:model="name" label="Nombre" />
            <x-ui.form.input wire:model="short_name" label="Abreviatura" />
        </div>

        <div class="mt-8 flex items-center justify-between">
            <x-ui.button href="{{ route('catalog.units') }}" variant="secondary">Cancelar</x-ui.button>
            <x-ui.button type="submit" variant="primary">
                {{ $isEdit ? 'Actualizar' : 'Crear' }}
            </x-ui.button>
        </div>
    </x-ui.form>
</div>
