<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Historial de Ventas</h1>
            <p class="text-sm text-text-muted">Listado histórico de comprobantes y estado de pagos.</p>
        </div>
    </div>

    <x-ui.datatable 
        :headers="[
            ['label' => 'ID Ticket', 'sort' => 'id'],
            ['label' => 'Fecha Transacción', 'sort' => 'created_at'],
            ['label' => 'Caja / Cajero'],
            ['label' => 'Condición'],
            ['label' => 'Total', 'sort' => 'total'],
            ['label' => 'Estado']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($sales as $sale)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    #{{ str_pad((string)$sale->id, 8, '0', STR_PAD_LEFT) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text">
                    {{ $sale->created_at->format('d/m/Y H:i') }}
                </td>
                <td class="px-6 py-4 text-sm text-text">
                    <div class="font-medium">{{ $sale->session->cashRegister->name ?? '-' }}</div>
                    <div class="text-xs text-text-muted mt-0.5">{{ $sale->user->name }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">
                    <span class="inline-flex rounded-full bg-surface-elevated px-2 py-1 text-xs font-semibold text-text border border-border uppercase">
                        {{ $sale->payment_condition }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-brand">
                    ${{ number_format($sale->total, 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">
                    @if($sale->status === 'completada')
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">COMPLETADA</span>
                    @else
                        <span class="inline-flex rounded-full bg-danger-soft px-2 py-1 text-xs font-semibold text-danger border border-danger/20">ANULADA</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-text-muted">No hay ventas registradas.</td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $sales->links() }}
        </x-slot>
    </x-ui.datatable>
</div>
