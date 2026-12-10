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
                <x-ui.form.input wire:model="name" label="Razón Social" />
            </div>

            <x-ui.form.input wire:model="fiscal_number" label="Documento Fiscal (RUC, NIT, EIN)" />

            <x-ui.form.select wire:model="base_currency" label="Moneda Base (Código ISO)">
                <option value="USD">Dólares Americanos (USD)</option>
                <option value="MXN">Pesos Mexicanos (MXN)</option>
                <option value="PEN">Soles Peruanos (PEN)</option>
                <option value="COP">Pesos Colombianos (COP)</option>
                <option value="ARS">Pesos Argentinos (ARS)</option>
                <option value="CLP">Pesos Chilenos (CLP)</option>
                <option value="EUR">Euros (EUR)</option>
            </x-ui.form.select>

            <div class="sm:col-span-2">
                <x-ui.form.input wire:model="fiscal_regime" label="Régimen Fiscal / Condición de Impuestos" />
            </div>

        </div>

        <div class="mt-8 flex justify-end">
            <x-ui.button type="submit" variant="primary">
                Guardar Configuración
            </x-ui.button>
        </div>
    </x-ui.form>
</div>
