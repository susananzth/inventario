<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Códigos de Cupón</h1>
            <p class="text-sm text-text-muted">Gestión manual de códigos promocionales únicos por canje.</p>
        </div>
        <x-ui.button variant="primary" href="{{ route('promotions.coupons.create') }}" class="!px-4 !py-2 !rounded-lg !text-sm !font-medium">
            Nuevo Cupón
        </x-ui.button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'Código', 'sort' => 'code'],
            ['label' => 'Descuento', 'sort' => 'discount_amount'],
            ['label' => 'Vigencia', 'sort' => 'expires_at'],
            ['label' => 'Límite/Restricciones', 'sort' => 'max_uses'],
            ['label' => 'Estado', 'sort' => 'is_active'],
            ['label' => 'Acciones']
        ]"
        :sortColumn="$sortColumn"
        :sortDirection="$sortDirection"
    >
        <x-slot name="actions"></x-slot>

        @forelse($coupons as $coupon)
            <tr class="hover:bg-surface-muted transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono font-bold tracking-widest text-brand">
                    {{ $coupon->code }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-text">
                    {{ $coupon->discount_type === 'percent' ? $coupon->discount_percentage.'%' : '$'.number_format($coupon->discount_amount->toFloat(), 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text-muted">
                    {{ $coupon->expires_at ? $coupon->expires_at->format('d/m/Y H:i') : 'Sin expiración' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-xs text-text">
                    <span class="block">Usos Max: {{ $coupon->max_uses ?? '∞' }}</span>
                    <span class="block text-text-muted">Monto Min. Ticket: {{ \App\Shared\Infrastructure\Support\MoneyFormatter::format($coupon->min_cart_amount) }}</span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($coupon->is_active && (!$coupon->expires_at || $coupon->expires_at >= now()))
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">VÁLIDO</span>
                    @else
                        <span class="inline-flex rounded-full bg-danger-soft px-2 py-1 text-xs font-semibold text-danger border border-danger/20">NO VÁLIDO</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                    <a href="{{ route('promotions.coupons.edit', $coupon->id) }}" class="text-brand hover:text-brand-hover inline-block">Editar</a>
                    <button type="button" @click="$dispatch('open-confirm-modal', { title: 'Eliminar Cupón', message: '¿Eliminar {{ addslashes($coupon->code) }}?', action: { method: 'deleteCoupon', payload: {{ $coupon->id }} } })" class="text-danger hover:text-danger/90 bg-transparent border-0 cursor-pointer ml-2 hover:underline inline-block">Eliminar</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-6 py-8 text-center text-text-muted">No hay cupones registrados.</td></tr>
        @endforelse

        <x-slot name="pagination">{{ $coupons->links() }}</x-slot>
    </x-ui.datatable>
    <x-ui.confirm-modal />
</div>
