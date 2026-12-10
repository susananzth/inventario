<div class="space-y-6">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between border-b border-border pb-4 gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Libro de Compras (Formato Referencial)</h1>
            <p class="text-sm text-text-muted">Registro auxiliar de compras con correlación de asientos.</p>
        </div>
        <div class="flex gap-3">
            <x-ui.form.input type="date" wire:model.live="startDate" />
            <x-ui.form.input type="date" wire:model.live="endDate" />
        </div>
    </div>

    <x-ui.datatable 
        :headers="[
            ['label' => 'Fecha', 'sort' => 'entry_date'],
            ['label' => 'ID Asiento', 'sort' => 'id'],
            ['label' => 'Documento'],
            ['label' => 'Debe (Cargo)', 'sort' => 'total_debit_amount'],
            ['label' => 'Haber (Abono)', 'sort' => 'total_credit_amount'],
            ['label' => 'Detalle Asiento']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($entries as $entry)
            <tr class="hover:bg-surface-muted transition-colors border-b border-border">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text">
                    {{ $entry->entry_date->format('d/m/Y') }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    AST-{{ str_pad((string)$entry->id, 6, '0', STR_PAD_LEFT) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text">
                    {{ $entry->description }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    {{ $entry->total_debit_currency }} {{ number_format($entry->total_debit->toFloat(), 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    {{ $entry->total_credit_currency }} {{ number_format($entry->total_credit->toFloat(), 2) }}
                </td>
                <td class="px-6 py-4 text-xs">
                    <ul class="space-y-1">
                        @foreach($entry->details as $detail)
                            <li class="flex justify-between gap-4 border-b border-border/30 pb-1 {{ $detail->type === 'debit' ? 'text-brand' : 'text-success' }}">
                                <span>{{ $detail->account_code }} - {{ $detail->account->name ?? 'N/A' }}</span>
                                <span class="font-bold">{{ $detail->type === 'debit' ? '(D)' : '(H)' }} {{ number_format($detail->money_amount->toFloat(), 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-text-muted">Aún no se ha integrado el módulo de Compras (Fase 10).</td>
            </tr>
        @endforelse

        <x-slot name="pagination">
            {{ $entries->links() }}
        </x-slot>
    </x-ui.datatable>
</div>
