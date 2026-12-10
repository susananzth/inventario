@php
    $fmt = fn ($money) => \App\Shared\Infrastructure\Support\MoneyFormatter::format($money);
    $session = $this->activeSession;
    $priced = $session ? $this->priced : null;
    $totals = $priced?->totals;
@endphp
<div class="flex flex-col -mx-4 -my-6 sm:-mx-6 lg:-mx-8 lg:h-[calc(100vh-4rem)] relative" x-data="{ sheet: false }" x-on:keydown.escape.window="sheet = false">
    @if (! $session)
        <div class="flex-1 flex flex-col items-center justify-center p-6 sm:p-12 text-center bg-surface m-4 sm:m-6 rounded-xl border border-border shadow-sm">
            <svg class="h-14 w-14 text-warning mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <h2 class="text-2xl font-bold text-text">No hay caja abierta</h2>
            @if (auth()->user()->hasPermissionTo('sales.registers.manage'))
                <p class="text-text-muted mt-2 mb-6">Abre tu turno para empezar a vender.</p>
                <form wire:submit="openRegister" class="w-full max-w-sm space-y-4 text-left">
                    <x-ui.form.select wire:model="registerId" label="Caja">
                        <option value="">Elige una caja…</option>
                        @foreach ($this->availableRegisters as $register)
                            <option value="{{ $register->id }}">{{ $register->name }} · {{ $register->branch->name }}</option>
                        @endforeach
                    </x-ui.form.select>
                    @error('registerId') <span class="text-danger text-sm block">{{ $message }}</span> @enderror
                    <x-ui.form.input type="number" step="0.01" min="0" inputmode="decimal" wire:model="openingAmount" label="Efectivo con el que abres" />
                    @error('openingAmount') <span class="text-danger text-sm block">{{ $message }}</span> @enderror
                    @error('open') <div class="rounded-xl bg-danger-soft p-3 text-sm font-bold text-danger border border-danger/30">{{ $message }}</div> @enderror
                    <x-ui.button type="submit" class="w-full font-bold text-lg !py-3" wire:loading.attr="disabled" wire:target="openRegister">Abrir caja y vender</x-ui.button>
                </form>
            @else
                <p class="text-text-muted mt-2">Pídele a un administrador que abra tu turno de caja.</p>
            @endif
        </div>
    @else
        <!-- Header POS -->
        <header class="bg-surface-elevated border-b border-border px-3 sm:px-6 py-3 flex flex-wrap items-center gap-3 shrink-0 shadow-sm z-10">
            <div class="flex flex-col min-w-0">
                <h1 class="text-lg sm:text-2xl font-black text-brand tracking-tight">Vender</h1>
                <span class="text-xs text-text-muted truncate">{{ $session->cashRegister->name }} · {{ $session->cashRegister->branch->name }}</span>
            </div>

            <div class="order-last sm:order-none flex-1 basis-full sm:basis-0 min-w-0 flex gap-2"
                 x-data="barcodeCamera()" x-on:keydown.escape.window="stop()">
                <input type="search" wire:model.live.debounce.300ms="searchQuery"
                       wire:keydown.enter="scanCode($event.target.value)"
                       enterkeyhint="search" autocomplete="off" autofocus
                       placeholder="Buscar o escanear código…"
                       class="flex-1 min-w-0 rounded-xl border border-border bg-surface text-text text-lg px-4 py-3 focus:ring-2 focus:ring-brand focus:outline-none" />
                <button type="button" x-show="supported" x-cloak x-on:click="start()"
                        class="shrink-0 rounded-xl border border-border bg-surface-elevated px-4 text-text hover:bg-surface-muted" aria-label="Escanear con la cámara">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 12h10"/></svg>
                </button>

                <div x-show="open" x-cloak class="fixed inset-0 z-50 bg-black/90 flex flex-col items-center justify-center p-4">
                    <video x-ref="video" playsinline muted class="w-full max-w-md rounded-xl bg-black"></video>
                    <p class="text-white mt-3 text-sm" x-text="message"></p>
                    <button type="button" x-on:click="stop()" class="mt-4 rounded-xl bg-white text-black font-bold px-8 py-3">Cerrar cámara</button>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-1 flex flex-col lg:flex-row lg:overflow-hidden">
            <!-- Catálogo -->
            <section class="lg:w-2/3 bg-surface p-3 sm:p-6 pb-28 lg:pb-6 overflow-y-auto">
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

                <div class="grid grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4">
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
                            @if (trim($searchQuery) !== '' && auth()->user()->hasPermissionTo('catalog.products.create'))
                                <button type="button" wire:click="openQuickCreate" class="block mx-auto mt-3 rounded-xl bg-brand text-white font-bold px-6 py-3">Crear «{{ \Illuminate\Support\Str::limit($searchQuery, 30) }}» y vender</button>
                            @endif
                            @if (trim($searchQuery) === '' && Route::has('start'))
                                <a href="{{ route('start') }}" class="block mt-3 text-brand font-bold">¿Empezando? Carga productos de ejemplo</a>
                            @endif
                        </div>
                    @endforelse
                </div>
            </section>

            <!-- Barra inferior (teléfono): resumen y acceso al ticket -->
            <div class="lg:hidden fixed inset-x-0 bottom-0 z-30 bg-surface-elevated border-t border-border shadow-[0_-4px_15px_-3px_rgba(0,0,0,0.1)] p-3 flex items-center gap-3"
                 x-show="!sheet">
                <button type="button" x-on:click="sheet = true" class="flex-1 text-left min-w-0">
                    <span class="block text-xs text-text-muted">{{ count($priced->lines) }} {{ count($priced->lines) === 1 ? 'producto' : 'productos' }} · ver ticket</span>
                    <span class="block text-2xl font-black text-brand leading-tight">{{ $fmt($totals->finalTotal) }}</span>
                </button>
                <x-ui.button variant="primary" wire:click="openPayment" :disabled="empty($cart)"
                    class="!px-6 !py-3 text-lg font-black rounded-xl {{ empty($cart) ? '!bg-border cursor-not-allowed opacity-50' : '!bg-success' }}">
                    Cobrar
                </x-ui.button>
            </div>
            <div class="lg:hidden fixed inset-0 z-30 bg-black/50" x-show="sheet" x-cloak x-on:click="sheet = false"></div>

            <!-- Ticket: hoja inferior en teléfono, columna fija en pantallas grandes -->
            <aside class="fixed inset-x-0 bottom-0 z-40 max-h-[85vh] rounded-t-2xl transition-transform duration-200 lg:static lg:z-10 lg:max-h-none lg:w-1/3 lg:rounded-none lg:translate-y-0 bg-surface-elevated border-t lg:border-t-0 lg:border-l border-border flex flex-col shadow-[0_-8px_30px_-5px_rgba(0,0,0,0.2)] lg:shadow-[-4px_0_15px_-3px_rgba(0,0,0,0.05)]"
                   :class="sheet ? 'translate-y-0' : 'translate-y-full'">
                <button type="button" class="lg:hidden flex flex-col items-center pt-2 pb-1" x-on:click="sheet = false" aria-label="Cerrar ticket">
                    <span class="h-1.5 w-12 rounded-full bg-border"></span>
                </button>
                <div class="flex-1 overflow-y-auto p-4 space-y-2">
                    @forelse($priced->lines as $line)
                        <div class="bg-surface border border-border rounded-lg p-3 flex items-center justify-between gap-2" wire:key="line-{{ $line->key }}">
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-text text-base truncate">{{ $line->name }}</h4>
                                <div class="text-sm text-text-muted">{{ rtrim(rtrim(number_format($line->quantity, 4, '.', ''), '0'), '.') }} x {{ $fmt($line->unitPrice) }}</div>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" wire:click="decrementQuantity('{{ $line->key }}')" class="w-11 h-11 rounded-lg border border-border text-xl font-bold" aria-label="Quitar uno">−</button>
                                <button type="button" wire:click="incrementQuantity('{{ $line->key }}')" class="w-11 h-11 rounded-lg border border-border text-xl font-bold" aria-label="Agregar uno">+</button>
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
                <div class="bg-surface-muted border-b border-border p-4 sm:p-6 flex flex-col gap-2">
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
                        <span class="text-3xl sm:text-4xl font-black text-brand">{{ $fmt($totals->finalTotal) }}</span>
                    </div>

                    <x-ui.button 
                        variant="primary"
                        wire:click="openPayment"
                        wire:loading.attr="disabled"
                        :disabled="empty($cart)"
                        class="mt-4 text-xl font-black rounded-xl !py-4 transition-transform active:scale-95 flex items-center justify-center gap-2 {{ empty($cart) ? '!bg-border cursor-not-allowed opacity-50' : '!bg-success hover:!bg-success/90 shadow-lg shadow-success/30' }}">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        COBRAR TICKET
                    </x-ui.button>
                </div>
            </aside>
        </main>


        <!-- Alta rápida de producto -->
        <x-ui.dialog wire:model="showQuickCreate" title="Producto nuevo" maxWidth="md">
            <form wire:submit="quickCreate" class="space-y-4">
                <x-ui.form.input wire:model="quickName" label="Nombre" />
                @error('quickName') <span class="text-danger text-sm block">{{ $message }}</span> @enderror
                <x-ui.form.input type="number" step="0.01" min="0" inputmode="decimal" wire:model="quickPrice" label="Precio de venta" />
                @error('quickPrice') <span class="text-danger text-sm block">{{ $message }}</span> @enderror
                <x-ui.form.input wire:model="quickBarcode" label="Código de barras (opcional)" />
                @error('quickBarcode') <span class="text-danger text-sm block">{{ $message }}</span> @enderror
                <x-ui.button type="submit" class="w-full font-bold text-lg !py-3" wire:loading.attr="disabled" wire:target="quickCreate">Guardar y agregar al ticket</x-ui.button>
            </form>
        </x-ui.dialog>

        <!-- Payment Modal -->
        <x-ui.dialog wire:model="showPaymentModal" title="Procesar Pagos" maxWidth="2xl">
            @if($showPaymentModal)
                <div class="space-y-6">
                    <div class="text-center rounded-xl bg-surface-muted py-4 border border-border">
                        <span class="text-sm font-medium text-text-muted">Total a Pagar</span>
                        <div class="text-4xl font-black text-brand">{{ $fmt($totals->finalTotal) }}</div>
                    </div>

                    @if ($this->fiscalEnabled)
                        @php
                            $receiptOptions = ['boleta' => 'Boleta', 'factura' => 'Factura'];
                            if (! $this->receiptRequired()) {
                                $receiptOptions = ['' => 'Sin comprobante'] + $receiptOptions;
                            }
                            $needsId = $receiptType === 'boleta'
                                && $totals->finalTotal->currency === 'PEN'
                                && $totals->finalTotal->amount >= config('fiscal.boleta_identity_threshold');
                        @endphp
                        <fieldset class="space-y-3 rounded-xl border border-border p-3">
                            <legend class="px-1 text-sm font-bold text-text">Comprobante</legend>
                            <div class="grid {{ count($receiptOptions) === 3 ? 'grid-cols-3' : 'grid-cols-2' }} gap-2" role="radiogroup">
                                @foreach ($receiptOptions as $value => $label)
                                    <button type="button" role="radio" aria-checked="{{ $receiptType === $value ? 'true' : 'false' }}"
                                        wire:click="setReceiptType('{{ $value }}')"
                                        class="rounded-lg px-3 py-3 font-bold border {{ $receiptType === $value ? 'bg-brand text-white border-brand' : 'bg-surface-elevated text-text border-border' }}">
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>

                            @if ($receiptType === 'factura')
                                <x-ui.form.input wire:model="customerDocNumber" inputmode="numeric" maxlength="11" label="RUC del cliente" />
                                <x-ui.form.input wire:model="customerName" label="Razón social" />
                                <x-ui.form.input wire:model="customerAddress" label="Dirección (opcional)" />
                            @elseif ($receiptType === 'boleta')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <x-ui.form.select wire:model="customerDocType" label="Documento del cliente">
                                        <option value="-">{{ $needsId ? 'Elige uno' : 'Sin documento' }}</option>
                                        <option value="1">DNI</option>
                                        <option value="4">Carné de extranjería</option>
                                        <option value="7">Pasaporte</option>
                                    </x-ui.form.select>
                                    <x-ui.form.input wire:model="customerDocNumber" label="Número" />
                                </div>
                                <x-ui.form.input wire:model="customerName" label="Nombre del cliente" />
                                @if ($needsId)
                                    <p class="text-sm text-text-muted">Desde S/ 700 la boleta lleva el documento y el nombre del cliente.</p>
                                @endif
                            @endif

                            @error('customer')
                                <p class="rounded-lg bg-danger-soft p-3 text-sm font-bold text-danger border border-danger/30">{{ $message }}</p>
                            @enderror
                        </fieldset>
                    @endif

                    <div class="space-y-3 max-h-[50vh] overflow-y-auto pr-1">
                        @foreach($payments as $index => $payment)
                            <div class="space-y-2 rounded-xl border border-border p-3" wire:key="payment-{{ $index }}">
                            <div class="flex gap-3 items-end">
                                <div class="flex-1 mb-[5px]">
                                    <x-ui.form.select wire:model="payments.{{ $index }}.method" label="Método">
                                        <option value="efectivo">Efectivo 💵</option>
                                        <option value="tarjeta">Tarjeta 💳</option>
                                        <option value="transferencia">Transferencia 📲</option>
                                    </x-ui.form.select>
                                </div>
                                <div class="flex-1 mb-[5px]">
                                    <x-ui.form.input type="number" step="0.01" inputmode="decimal" wire:model.live="payments.{{ $index }}.amount" label="Monto" />
                                </div>
                                <button type="button" wire:click="removePaymentLine({{ $index }})" class="mb-2 p-3 rounded-lg text-danger hover:bg-danger-soft transition-colors" aria-label="Quitar pago">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </div>
                            @if (($payment['method'] ?? '') === 'efectivo')
                                @php
                                    $due = $totals->finalTotal->toFloat();
                                    $bills = collect([5, 10, 20, 50, 100, 200])->filter(fn ($b) => $b >= $due)->take(3)->values();
                                @endphp
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="setPaymentAmount({{ $index }}, {{ $due }})" class="rounded-lg bg-brand text-white font-bold px-4 py-2">Exacto</button>
                                    @foreach ($bills as $bill)
                                        <button type="button" wire:click="setPaymentAmount({{ $index }}, {{ $bill }})" class="rounded-lg border border-border bg-surface-elevated font-bold px-4 py-2">{{ $bill }}</button>
                                    @endforeach
                                </div>
                            @endif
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

                    <div class="flex flex-wrap gap-3 justify-between items-center rounded-xl p-4 {{ $isSufficient ? 'bg-success-soft border border-success/30' : 'bg-danger-soft border border-danger/30' }}">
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
                            class="!px-6 !py-4 text-lg sm:text-xl font-black rounded-xl transition-all w-full sm:w-auto {{ $isSufficient ? '!bg-brand hover:!bg-brand-hover active:scale-95 shadow-lg' : '!bg-border cursor-not-allowed' }}">
                            CONFIRMAR VENTA
                        </x-ui.button>
                    </div>
                </div>
            @endif
        </x-ui.dialog>
    @endif

    @script
    <script>
        Alpine.data('barcodeCamera', () => ({
            open: false,
            message: 'Apunta al código de barras',
            stream: null,
            timer: null,
            supported: typeof window.BarcodeDetector !== 'undefined' && !!navigator.mediaDevices?.getUserMedia,
            async start() {
                try {
                    const detector = new BarcodeDetector();
                    this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                    this.open = true;
                    await this.$nextTick();
                    this.$refs.video.srcObject = this.stream;
                    await this.$refs.video.play();
                    this.timer = setInterval(async () => {
                        try {
                            const codes = await detector.detect(this.$refs.video);
                            if (codes.length) {
                                const value = codes[0].rawValue;
                                this.stop();
                                this.$wire.scanCode(value);
                            }
                        } catch (e) { /* un cuadro sin código: se sigue intentando */ }
                    }, 250);
                } catch (e) {
                    this.stop();
                    alert('No se pudo usar la cámara. Revisa el permiso del navegador.');
                }
            },
            stop() {
                clearInterval(this.timer);
                this.stream?.getTracks().forEach(t => t.stop());
                this.stream = null;
                this.open = false;
            },
        }));
    </script>
    @endscript
</div>
