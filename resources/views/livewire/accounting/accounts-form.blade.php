<div>
    <x-ui.dialog wire:model="isOpen" title="Nueva Cuenta Contable">
        <form wire:submit.prevent="save" class="space-y-4">
            <x-ui.form.input wire:model="code" label="Código (PCGE)" placeholder="Ej. 104" required />
            <x-ui.form.input wire:model="name" label="Nombre de Cuenta" placeholder="Ej. Cuentas Corrientes" required />
            <x-ui.form.select wire:model="type" label="Elemento / Tipo" required>
                <option value="asset">Activo (Elemento 1-3)</option>
                <option value="liability">Pasivo (Elemento 4)</option>
                <option value="equity">Patrimonio (Elemento 5)</option>
                <option value="expense">Gastos (Elemento 6)</option>
                <option value="income">Ingresos (Elemento 7)</option>
            </x-ui.form.select>
            <div class="pt-2">
                <x-ui.form.checkbox wire:model="is_group" label="Es divisionaria/agrupadora (No imputable directo)" />
            </div>
            
            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button type="button" variant="secondary" wire:click="$set('isOpen', false)">Cancelar</x-ui.button>
                <x-ui.button type="submit" variant="primary">Guardar</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>
</div>
