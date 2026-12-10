<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Plan de Cuentas (PCGE)</h1>
            <p class="text-sm text-text-muted">Gestión de cuentas contables para generación de asientos automáticos.</p>
        </div>
        <x-ui.button wire:click="$dispatch('createAccount')" variant="primary">
            Nueva Cuenta
        </x-ui.button>
    </div>

    <x-ui.datatable 
        :headers="[
            ['label' => 'Código', 'sort' => 'code'],
            ['label' => 'Nombre', 'sort' => 'name'],
            ['label' => 'Tipo', 'sort' => 'type'],
            ['label' => 'Agrupador'],
            ['label' => 'Estado']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($accounts as $account)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    {{ $account->code }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text {{ $account->is_group ? 'font-bold' : '' }}">
                    {{ $account->name }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text uppercase">
                    {{ $account->type }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                    @if($account->is_group)
                        <span class="inline-flex rounded-full bg-brand-soft px-2 py-1 text-xs font-semibold text-brand border border-brand/20">SÍ</span>
                    @else
                        <span class="inline-flex rounded-full bg-surface-elevated px-2 py-1 text-xs font-semibold text-text-muted border border-border">NO</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">
                    <x-ui.form.checkbox wire:click="toggleActive('{{ $account->code }}')" :checked="$account->is_active" />
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-6 py-8 text-center text-text-muted">No hay cuentas registradas.</td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $accounts->links() }}
        </x-slot>
    </x-ui.datatable>
    
    <livewire:accounting.accounts-form />
</div>
