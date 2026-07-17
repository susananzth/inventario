<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Libro Kardex</h1>
            <p class="text-sm text-text-muted">Auditoría inmutable de todas las transacciones físicas por almacén.</p>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="flex gap-4 mb-4">
        <select wire:model.live="statusFilter" class="rounded-md border-border bg-surface text-sm px-3 py-2 border shadow-sm">
            <option value="disponible">Stock Disponible</option>
            <option value="danado">Stock Dañado / Merma</option>
            <option value="en_transito">Consolidado en Tránsito</option>
            <option value="en_evaluacion">En Evaluación (Cuarentena)</option>
        </select>
        <!-- Extensions for Branch and Variant filters could go here -->
    </div>

    <x-ui.datatable 
        :headers="[
            ['label' => 'Fecha Transacción', 'sort' => 'created_at'],
            ['label' => 'Almacén'],
            ['label' => 'Producto / SKU'],
            ['label' => 'Operación'],
            ['label' => 'Cant.'],
            ['label' => 'Responsable / Motivo']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($movements as $movement)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text">
                    {{ $movement->created_at->format('d/m/Y H:i') }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-text">
                    {{ $movement->branch->name }}
                </td>
                <td class="px-6 py-4 text-sm text-text">
                    <div class="font-medium">{{ $movement->variant->sku }}</div>
                    <div class="text-xs text-text-muted mt-0.5">{{ $movement->variant->product->name }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($movement->type === 'in')
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">
                            ENTRADA
                        </span>
                    @else
                        <span class="inline-flex rounded-full bg-danger-soft px-2 py-1 text-xs font-semibold text-danger border border-danger/20">
                            SALIDA
                        </span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold {{ $movement->type === 'in' ? 'text-success' : 'text-danger' }}">
                    {{ $movement->type === 'in' ? '+' : '-' }}{{ number_format($movement->quantity, 2) }}
                </td>
                <td class="px-6 py-4 text-sm text-text">
                    <div>{{ $movement->user->name ?? 'Sistema' }}</div>
                    <div class="text-xs text-text-muted mt-0.5" title="{{ $movement->reason }}">
                        {{ Str::limit($movement->reason, 40) }}
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-text-muted">No se encontraron movimientos.</td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $movements->links() }}
        </x-slot>
    </x-ui.datatable>
</div>
