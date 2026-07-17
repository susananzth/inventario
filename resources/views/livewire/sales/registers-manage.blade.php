<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Gestión de Cajas</h1>
            <p class="text-sm text-text-muted">Apertura y Arqueo de Turno</p>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <svg class="w-5 h-5 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($activeSession)
        <!-- Cierre de Caja -->
        <div class="bg-surface-elevated border border-border shadow-sm rounded-xl overflow-hidden">
            <div class="bg-brand text-white p-6">
                <h2 class="text-xl font-bold flex items-center gap-2">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    Turno Activo: {{ $activeSession->cashRegister->name }}
                </h2>
                <p class="text-white/80 mt-1">Abierto desde: {{ $activeSession->opened_at->format('d/m/Y H:i') }} | Sucursal: {{ $activeSession->cashRegister->branch->name }}</p>
            </div>
            
            <div class="p-6">
                <div class="mb-6 p-4 bg-surface-muted rounded-lg border border-border">
                    <span class="text-sm text-text-muted block font-medium">Bolsa Inicial Declarada</span>
                    <span class="text-3xl font-bold text-text">${{ number_format($activeSession->opening_amount, 2) }}</span>
                </div>

                <form wire:submit="closeRegister" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-text">Dinero Físico en Caja (Arqueo Final) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" wire:model="actual_close_amount" class="mt-1 block w-full text-lg rounded-md border-border bg-surface shadow-sm focus:border-brand px-4 py-3 border" placeholder="0.00">
                        @error('actual_close_amount') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text">Observaciones de Cierre</label>
                        <textarea wire:model="close_notes" rows="2" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-sm px-3 py-2 border" placeholder="Justificación de sobrantes/faltantes si aplica..."></textarea>
                    </div>

                    <div class="pt-4 flex justify-end">
                        <button type="submit" class="bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-900 px-6 py-3 rounded-lg font-bold text-base hover:opacity-90 transition-opacity">
                            Realizar Arqueo y Cerrar Caja
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <!-- Apertura de Caja -->
        <div class="bg-surface-elevated border border-border shadow-sm rounded-xl p-6">
            <h2 class="text-lg font-bold text-text mb-4">Apertura de Nuevo Turno</h2>
            @error('open')
                <div class="mb-4 rounded-lg bg-danger-soft p-4 text-sm text-danger border border-danger/30">
                    {{ $message }}
                </div>
            @enderror

            <form wire:submit="openRegister" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-text">Seleccionar Caja de Cobro <span class="text-danger">*</span></label>
                    <select wire:model="selected_cash_register_id" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand sm:text-lg px-4 py-3 border">
                        <option value="">-- Elija la caja a operar --</option>
                        @foreach($availableRegisters as $reg)
                            <option value="{{ $reg->id }}">{{ $reg->name }} ({{ $reg->branch->name }})</option>
                        @endforeach
                    </select>
                    @error('selected_cash_register_id') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-text">Monto Inicial (Base física) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" wire:model="opening_amount" class="mt-1 block w-full text-lg font-mono rounded-md border-border bg-surface shadow-sm focus:border-brand px-4 py-3 border">
                    @error('opening_amount') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-brand text-white px-6 py-3 rounded-lg font-bold text-lg hover:bg-brand-hover transition-colors flex justify-center items-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                        </svg>
                        Aperturar Caja
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
