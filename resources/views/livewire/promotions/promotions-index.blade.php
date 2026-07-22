<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Promociones Automáticas</h1>
            <p class="text-sm text-text-muted">Reglas de descuento aplicadas automáticamente en el carrito.</p>
        </div>
        <x-ui.button variant="primary" href="{{ route('promotions.auto.create') }}" class="!px-4 !py-2 !rounded-lg !text-sm !font-medium">
            Nueva Promoción
        </x-ui.button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'Nombre', 'sort' => 'name'],
            ['label' => 'Descuento', 'sort' => 'discount_amount'],
            ['label' => 'Apilable', 'sort' => 'is_stackable'],
            ['label' => 'Vigencia', 'sort' => 'start_date'],
            ['label' => 'Estado', 'sort' => 'is_active'],
            ['label' => 'Acción']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($promotions as $promo)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-text">
                    {{ $promo->name }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold {{ $promo->discount_type === 'percent' ? 'text-brand' : 'text-success' }}">
                    {{ $promo->discount_type === 'percent' ? $promo->discount_percentage.'%' : '$'.number_format($promo->discount_amount->toFloat(), 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($promo->is_stackable)
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">SÍ</span>
                    @else
                        <span class="inline-flex rounded-full bg-warning-soft px-2 py-1 text-xs font-semibold text-warning border border-warning/20">NO (Excluyente)</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text-muted">
                    {{ $promo->start_date->format('d/m/Y') }} - {{ $promo->end_date->format('d/m/Y') }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($promo->is_active && $promo->end_date >= now())
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">VIGENTE</span>
                    @else
                        <span class="inline-flex rounded-full bg-danger-soft px-2 py-1 text-xs font-semibold text-danger border border-danger/20">INACTIVA</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                    <a href="{{ route('promotions.auto.edit', $promo->id) }}" class="text-brand hover:text-brand-hover inline-block">Editar</a>
                    <button type="button" @click="$dispatch('open-confirm-modal', { title: 'Eliminar Promoción', message: '¿Eliminar {{ addslashes($promo->name) }}?', action: { method: 'deletePromotion', payload: {{ $promo->id }} } })" class="text-danger hover:text-danger/90 bg-transparent border-0 cursor-pointer ml-2 hover:underline inline-block">Eliminar</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-6 py-8 text-center text-text-muted">No hay promociones registradas.</td></tr>
        @endforelse

        <x-slot name="pagination">{{ $promotions->links() }}</x-slot>
    </x-ui.datatable>
    <x-ui.confirm-modal />
</div>
