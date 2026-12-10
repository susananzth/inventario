@php
    $fmt = fn ($money) => \App\Shared\Infrastructure\Support\MoneyFormatter::format($money);
    $session = $this->activeSession;
    $priced = $session ? $this->priced : null;
    $totals = $priced?->totals;
@endphp
<div class="h-full flex flex-col -m-6 relative">
    @if (! $session)
        <div class="flex-1 flex flex-col items-center justify-center p-12 text-center bg-surface m-6 rounded-xl border border-border shadow-sm">
            <svg class="h-16 w-16 text-warning mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <h2 class="text-2xl font-bold text-text">No hay caja aperturada</h2>
            <p class="text-text-muted mt-2 mb-6">Para emitir comprobantes y operar el POS debes abrir el turno de caja primero.</p>
            <x-ui.button href="{{ route('sales.registers') }}" class="px-8 py-3 font-bold text-lg">Ir a Gestión de Cajas</x-ui.button>
        </div>
    @else
        <!-- Header POS -->
        <header class="bg-surface-elevated border-b border-border px-6 py-4 flex items-center justify-between shrink-0 shadow-sm z-10">
            <div class="flex flex-col">
                <h1 class="text-2xl font-black text-brand tracking-tight">TERMINAL POS</h1>
                <span class="text-xs text-text-muted mt-0.5">CAJA: {{ $session->cashRegister->name }} | {{ $session->cashRegister->branch->name }}</span>
            </div>
            
            <div class="w-1/3">
                <x-ui.form.input wire:model.live.debounce.300ms="searchQuery" placeholder="Buscar producto o código de barras..." class="w-full text-lg rounded-xl !py-3" />
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="text-sm font-bold text-text">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-success flex items-center justify-end gap-1"><span class="w-2 h-2 rounded-full bg-success"></span> Sesión Activa</p>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-1 flex overflow-hidden">
            <!-- Left: Catalog -->
            <section class="w-2/3 bg-surface p-6 overflow-y-auto">
                @error('pos')
                    <div class="mb-4 rounded-xl bg-danger-soft p-4 text-base font-bold text-danger border border-danger/30">{{ $message }}</div>
                @enderror
                @if (session()->has('success'))
                    <div class="mb-4 rounded-xl bg-success-soft p-4 text-base font-bold text-success border border-success/30">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session()->has('error'))
                    <div class="mb-4 rounded-xl bg-danger-soft p-4 text-base font-bold text-danger border border-danger/30">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
                    @forelse($this->catalog as $item)
                        @php
                            $isCombo = $item instanceof \App\Modules\Promotions\Domain\Models\Combo;
                            $name = $isCombo ? $item->name : $item->product->name;
                            $itemPrice = $item->price;
                            $hasPrice = $itemPrice !== null && $itemPrice->amount > 0;
                        @endphp
                        <button wire:key="catalog-{{ $isCombo ? 'c' : 'v' }}-{{ $item->id }}"
                                wire:click="addToCart('{{ $isCombo ? 'combo' : 'variant' }}', {{ $item->id }})"
                                @disabled(! $hasPrice)
                                class="bg-surface-elevated hover:bg-surface-muted transition-colors border {{ $isCombo ? 'border-brand' : 'border-border' }} rounded-xl p-4 text-left shadow-sm flex flex-col gap-2 focus:ring-4 focus:ring-brand focus:outline-none relative overflow-hidden disabled:opacity-50 disabled:cursor-not-allowed">
                            @if($isCombo) <span class="absolute top-0 right-0 bg-brand text-white text-[10px] font-bold px-2 py-0.5 rounded-bl-lg">COMBO</span> @endif
                            <span class="text-xs font-mono bg-surface text-text-muted px-2 py-1 rounded w-fit">{{ $item->sku }}</span>
                            <span class="text-lg font-bold text-text leading-tight">{{ \Illuminate\Support\Str::limit($name, 40) }}</span>
                            @if($hasPrice)
                                <span class="text-xl font-black {{ $isCombo ? 'text-brand' : 'text-text' }} mt-auto">{{ $fmt($itemPrice) }}</span>
                            @else
                                <span class="text-sm font-bold text-danger mt-auto">Sin precio</span>
                            @endif
                        </button>
                    @empty
                        <div class="col-span-full py-12 text-center text-text-muted text-lg">
                            No se encontraron productos coincidentes.
                        </div>
                    @endforelse
                </div>
            </section>

            <!-- Right: Ticket / Cart -->
            <aside class="w-1/3 bg-surface-elevated border-l border-border flex flex-col shadow-[-4px_0_15px_-3px_rgba(0,0,0,0.05)] z-10">
                <div class="flex-1 overflow-y-auto p-4 space-y-2">
                    @forelse($priced->lines as $line)
                        <div class="bg-surface border border-border rounded-lg p-3 flex items-center justify-between gap-2" wire:key="line-{{ $line->key }}">
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-text text-base truncate">{{ $line->name }}</h4>
                                <div class="text-sm text-text-muted">{{ rtrim(rtrim(number_format($line->quantity, 4, '.', ''), '0'), '.') }} x {{ $fmt($line->unitPrice) }}</div>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" wire:click="decrementQuantity('{{ $line->key }}')" class="w-9 h-9 rounded-lg border border-border text-lg font-bold" aria-label="Quitar uno">−</button>
                                <button type="button" wire:click="incrementQuantity('{{ $line->key }}')" class="w-9 h-9 rounded-lg border border-border text-lg font-bold" aria-label="Agregar uno">+</button>
                            </div>
                            <div class="text-right flex flex-col justify-between items-end gap-2">
                                <span class="font-black text-text text-lg">{{ $fmt($line->lineTotal) }}</span>
                                <button wire:click="removeFromCart('{{ $line->key }}')" class="text-danger hover:text-danger/80" aria-label="Eliminar">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="h-full flex flex-col items-center justify-center text-text-muted opacity-50">
                            <svg class="w-16 h-16 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            <span class="text-lg font-medium">Ticket Vacío</span>
                        </div>
                    @endforelse
                </div>

                <!-- Coupon Input -->
                <div class="px-4 py-3 bg-surface border-y border-border">
                    <label class="block text-xs font-bold text-text mb-1 uppercase tracking-wider">Cupón de Descuento</label>
                    <div class="flex gap-2">
                        <x-ui.form.input wire:model.defer="couponCode" placeholder="Código" class="flex-1 uppercase" />
                        <x-ui.button variant="primary" wire:click="applyCoupon" class="!bg-gray-800 !hover:bg-gray-700">Aplicar</x-ui.button>
                    </div>
                    @error('coupon') <span class="text-danger text-xs mt-1 block">{{ $message }}</span> @enderror
                    @if($appliedCoupon)
                        <div class="mt-2 flex items-center justify-between bg-success-soft text-success text-xs px-3 py-1.5 rounded-lg border border-success/30 font-bold">
                            <span>Cupón Aplicado: {{ $appliedCoupon }}</span>
                            <x-ui.button variant="ghost" wire:click="removeCoupon" class="text-danger hover:text-danger/80">Quitar</x-ui.button>
                        </div>
                    @endif
                </div>

                <!-- Totals and Action -->
                <div class="bg-surface-muted border-b border-border p-6 flex flex-col gap-2">
                    <div class="flex justify-between text-text-muted text-base">
                        <span>Subtotal</span>
                        <span>{{ $fmt($totals->baseSubtotal) }}</span>
                    </div>
                    @if($totals->totalDiscount->amount > 0)
                    <div class="flex justify-between text-text-muted text-base text-success font-bold">
                        <span>Descuentos</span>
                        <span>-{{ $fmt($totals->totalDiscount) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between text-text-muted text-base">
                        <span>Incluye impuestos</span>
                        <span>{{ $fmt($totals->taxAmount) }}</span>
                    </div>
                    <div class="flex justify-between items-end mt-2 pt-2 border-t border-border">
                        <span class="text-xl font-bold text-text">TOTAL A PAGAR</span>
                        <span class="text-4xl font-black text-brand">{{ $fmt($totals->finalTotal) }}</span>
                    </div>

                    <x-ui.button 
                        variant="primary"
                        wire:click="openPayment"
                        wire:loading.attr="disabled"
                        :disabled="empty($cart)"
                        class="mt-6 text-xl font-black rounded-xl !py-5 transition-transform active:scale-95 flex items-center justify-center gap-2 {{ empty($cart) ? '!bg-border cursor-not-allowed opacity-50' : '!bg-success hover:!bg-success/90 shadow-lg shadow-success/30' }}">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        COBRAR TICKET
                    </x-ui.button>
                </div>
            </aside>
        </main>

        <!-- Payment Modal -->
        <x-ui.dialog wire:model="showPaymentModal" title="Procesar Pagos" maxWidth="2xl">
            @if($showPaymentModal)
                <div class="space-y-6">
                    <div class="text-center rounded-xl bg-surface-muted py-4 border border-border">
                        <span class="text-sm font-medium text-text-muted">Total a Pagar</span>
                        <div class="text-4xl font-black text-brand">{{ $fmt($totals->finalTotal) }}</div>
                    </div>

                    <div class="space-y-4 max-h-64 overflow-y-auto pr-2">
                        @foreach($payments as $index => $payment)
                            <div class="flex gap-4 items-end" wire:key="payment-{{ $index }}">
                                <div class="flex-1 mb-[5px]">
                                    <x-ui.form.select wire:model="payments.{{ $index }}.method" label="Método">
                                        <option value="efectivo">Efectivo 💵</option>
                                        <option value="tarjeta">Tarjeta 💳</option>
                                        <option value="transferencia">Transferencia 📲</option>
                                    </x-ui.form.select>
                                </div>
                                <div class="flex-1 mb-[5px]">
                                    <x-ui.form.input type="number" step="0.01" wire:model.live="payments.{{ $index }}.amount" label="Monto" />
                                </div>
                                <button type="button" wire:click="removePaymentLine({{ $index }})" class="mb-2 p-3 rounded-lg text-danger hover:bg-danger-soft transition-colors">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" wire:click="addPaymentLine" class="w-full py-3 rounded-xl border-2 border-dashed border-border text-text hover:bg-surface-muted hover:border-brand transition-colors font-bold flex justify-center items-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Añadir otro método de pago
                    </button>
                    
                    @php
                       $paidSum = collect($payments)->sum('amount');
                       $difference = round($paidSum, 2) - round($totals->finalTotal->toFloat(), 2);
                       $isSufficient = $difference >= 0;
                    @endphp

                    <div class="flex justify-between items-center rounded-xl p-4 {{ $isSufficient ? 'bg-success-soft border border-success/30' : 'bg-danger-soft border border-danger/30' }}">
                        <div>
                            <span class="block text-sm font-bold {{ $isSufficient ? 'text-success' : 'text-danger' }}">
                                {{ $isSufficient ? 'Vuelto a entregar:' : 'Falta por pagar:' }}
                            </span>
                            <span class="text-2xl font-black {{ $isSufficient ? 'text-success' : 'text-danger' }}">
                                {{ $fmt(\App\Shared\Domain\ValueObjects\Money::fromFloat(abs($difference), $totals->finalTotal->currency)) }}
                            </span>
                        </div>
                        <x-ui.button 
                            variant="primary"
                            wire:click="processSale"
                            wire:loading.attr="disabled"
                            wire:target="processSale"
                            :disabled="!$isSufficient"
                            class="!px-8 !py-4 text-xl font-black rounded-xl transition-all {{ $isSufficient ? '!bg-brand hover:!bg-brand-hover active:scale-95 shadow-lg' : '!bg-border cursor-not-allowed' }}">
                            CONFIRMAR VENTA
                        </x-ui.button>
                    </div>
                </div>
            @endif
        </x-ui.dialog>
    @endif
</div>
