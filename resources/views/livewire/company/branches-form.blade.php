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
            <x-ui.form.input wire:model="name" label="Nombre de la Sucursal *" autofocus />
            <x-ui.form.input wire:model="code" label="Código Interno (Opcional)" />
            <x-ui.form.textarea wire:model="address" label="Dirección Física (Opcional)" rows="3" />

            <x-ui.form.checkbox wire:model="is_active" label="Sucursal Activa" />
        </div>

        <div class="mt-8 flex items-center justify-between">
            <x-ui.button href="{{ route('company.branches') }}" variant="secondary">Cancelar</x-ui.button>
            <x-ui.button type="submit" variant="primary">
                {{ $isEdit ? 'Actualizar Sucursal' : 'Crear Sucursal' }}
            </x-ui.button>
        </div>
    </x-ui.form>
</div>
