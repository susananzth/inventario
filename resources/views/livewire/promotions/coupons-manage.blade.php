<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Códigos de Cupón</h1>
            <p class="text-sm text-text-muted">Gestión manual de códigos promocionales únicos por canje.</p>
        </div>
        <button wire:click="openModal" class="bg-brand text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-brand-hover">
            Nuevo Cupón
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.datatable 
        :headers="[
            ['label' => 'Código', 'sort' => 'code'],
            ['label' => 'Descuento', 'sort' => 'discount_value'],
            ['label' => 'Vigencia', 'sort' => 'expires_at'],
            ['label' => 'Límite/Restricciones', 'sort' => 'max_uses'],
            ['label' => 'Estado', 'sort' => 'is_active']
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
                    {{ $coupon->discount_type === 'percent' ? $coupon->discount_value.'%' : '$'.number_format($coupon->discount_value, 2) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-text-muted">
                    {{ $coupon->expires_at ? $coupon->expires_at->format('d/m/Y H:i') : 'Sin expiración' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-xs text-text">
                    <span class="block">Usos Max: {{ $coupon->max_uses ?? '∞' }}</span>
                    <span class="block text-text-muted">Monto Min. Ticket: ${{ number_format($coupon->min_cart_amount, 2) }}</span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($coupon->is_active && (!$coupon->expires_at || $coupon->expires_at >= now()))
                        <span class="inline-flex rounded-full bg-success-soft px-2 py-1 text-xs font-semibold text-success border border-success/20">VÁLIDO</span>
                    @else
                        <span class="inline-flex rounded-full bg-danger-soft px-2 py-1 text-xs font-semibold text-danger border border-danger/20">NO VÁLIDO</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                    <button wire:click="openModal({{ $coupon->id }})" class="text-brand hover:text-brand-hover">Editar</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-6 py-8 text-center text-text-muted">No hay cupones registrados.</td></tr>
        @endforelse

        <x-slot name="pagination">{{ $coupons->links() }}</x-slot>
    </x-ui.datatable>

    <x-ui.modal wire:model="showModal" title="{{ $editingId ? 'Editar Cupón' : 'Nuevo Cupón' }}">
        @if($showModal)
        <div class="space-y-4">
            
            <div>
                <label class="block text-sm font-medium text-text mb-1">Código del Cupón</label>
                <div class="flex gap-2">
                    <input type="text" wire:model="code" class="block w-full font-mono uppercase tracking-widest text-lg rounded-md border-border bg-surface shadow-sm focus:border-brand px-3 py-2 border flex-1">
                    <button wire:click="generateCode" type="button" class="bg-surface-muted border border-border px-3 rounded-md text-sm font-medium hover:bg-surface-elevated">Generar</button>
                </div>
                @error('code') <span class="text-danger text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-text mb-1">Tipo de Descuento</label>
                    <select wire:model="discountType" class="block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border">
                        <option value="fixed">Monto Fijo ($)</option>
                        <option value="percent">Porcentaje (%)</option>
                    </select>
                </div>
                <x-ui.form.input wire:model="discountValue" type="number" step="0.01" label="Valor a descontar" />
            </div>

            <div class="grid grid-cols-2 gap-4 border-t border-border pt-4">
                <x-ui.form.input wire:model="minCartAmount" type="number" step="0.01" label="Monto Mínimo de Compra ($)" placeholder="0.00" />
                <x-ui.form.input wire:model="maxUses" type="number" step="1" label="Límite Total de Usos" placeholder="Dejar en blanco para ilimitado" />
            </div>

            <div class="grid grid-cols-1 gap-4">
                <x-ui.form.input wire:model="expiresAt" type="datetime-local" label="Fecha de Expiración" />
            </div>

            <div class="flex items-center pt-2">
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" wire:model="isActive" class="sr-only peer">
                    <div class="w-11 h-6 bg-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-success"></div>
                    <span class="ml-3 text-sm font-medium text-text">Cupón Activo</span>
                </label>
            </div>

            <div class="mt-6 flex justify-end gap-3 border-t border-border pt-4">
                <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 bg-surface text-text border border-border rounded-lg text-sm font-medium">Cancelar</button>
                <button type="button" wire:click="save" class="px-4 py-2 bg-brand text-white rounded-lg text-sm font-medium">Guardar Cupón</button>
            </div>
        </div>
        @endif
    </x-ui.modal>
</div>
