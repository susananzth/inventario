<div class="max-w-3xl mx-auto">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">Configuración de Empresa</h1>
        <p class="text-sm text-text-muted">Ajusta los detalles generales y configuraciones maestras de la firma.</p>
    </div>

    @if (session()->has('success'))
        <div class="mb-6 rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30 flex items-center gap-2">
            <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <x-ui.form submit="save" class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            
            <div class="sm:col-span-2">
                <label for="name" class="block text-sm font-medium text-text">Razón Social</label>
                <input type="text" id="name" wire:model="name" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                @error('name') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="fiscal_number" class="block text-sm font-medium text-text">Documento Fiscal (RUC, NIT, EIN)</label>
                <input type="text" id="fiscal_number" wire:model="fiscal_number" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                @error('fiscal_number') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="base_currency" class="block text-sm font-medium text-text">Moneda Base (Código ISO)</label>
                <select id="base_currency" wire:model="base_currency" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                    <option value="USD">Dólares Americanos (USD)</option>
                    <option value="MXN">Pesos Mexicanos (MXN)</option>
                    <option value="PEN">Soles Peruanos (PEN)</option>
                    <option value="COP">Pesos Colombianos (COP)</option>
                    <option value="ARS">Pesos Argentinos (ARS)</option>
                    <option value="CLP">Pesos Chilenos (CLP)</option>
                    <option value="EUR">Euros (EUR)</option>
                </select>
                @error('base_currency') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="fiscal_regime" class="block text-sm font-medium text-text">Régimen Fiscal / Condición de Impuestos</label>
                <input type="text" id="fiscal_regime" wire:model="fiscal_regime" class="mt-1 block w-full rounded-md border-border bg-surface shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 py-2 border">
                @error('fiscal_regime') <span class="text-danger text-xs mt-1">{{ $message }}</span> @enderror
            </div>

        </div>

        <div class="mt-8 flex justify-end">
            <button type="submit" class="inline-flex justify-center rounded-md border border-transparent bg-brand py-2 px-4 text-sm font-medium text-white shadow-sm hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
                Guardar Configuración
            </button>
        </div>
    </x-ui.form>
</div>
