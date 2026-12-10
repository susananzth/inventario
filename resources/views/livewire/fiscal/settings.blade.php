<div class="max-w-3xl mx-auto">
    <div class="mb-6 border-b border-border pb-4">
        <h1 class="text-2xl font-bold tracking-tight text-text">Facturación electrónica</h1>
        <p class="text-sm text-text-muted">Boletas y facturas que se envían a SUNAT. Empieza en modo de prueba y pasa a producción cuando tengas tu certificado.</p>
    </div>

    @if (session()->has('success'))
        <div class="mb-6 rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30">{{ session('success') }}</div>
    @endif

    <x-ui.form submit="save" class="bg-surface-elevated rounded-xl shadow-sm border border-border p-6">
        <x-ui.form.toggle wire:model="enabled" label="Emitir boletas y facturas electrónicas" />

        <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div>
                <p class="block text-sm font-medium text-text-muted mb-1">RUC del negocio</p>
                <p class="mt-1 text-text font-semibold">{{ $ruc ?: 'Sin RUC' }}</p>
                <a href="{{ route('company.settings') }}" class="text-sm text-brand underline" wire:navigate>Cambiar en Configuración</a>
            </div>

            <x-ui.form.select wire:model.live="provider" label="Cómo se envía a SUNAT">
                <option value="sunat_direct">Directo a SUNAT (gratis, con tu certificado)</option>
                <option value="nubefact">Por un OSE: Nubefact (servicio pagado)</option>
            </x-ui.form.select>

            @if ($provider === 'nubefact')
                <x-ui.form.input wire:model="ose_url" type="url" label="Ruta de tu cuenta Nubefact" placeholder="https://api.nubefact.com/api/v1/..." />
                <x-ui.form.input wire:model="ose_token" type="password" autocomplete="off"
                    label="{{ $hasOseToken ? 'Token (guardado; escribe para cambiarlo)' : 'Token' }}" />
            @endif

            <x-ui.form.select wire:model.live="environment" label="Modo">
                <option value="beta">Prueba (beta de SUNAT, sin valor tributario)</option>
                <option value="production">Producción (comprobantes reales)</option>
            </x-ui.form.select>

            <div class="sm:col-span-2">
                <x-ui.form.input wire:model="legal_name" label="Razón social (como figura en SUNAT)" />
            </div>
            <x-ui.form.input wire:model="trade_name" label="Nombre comercial (opcional)" />
            <x-ui.form.input wire:model="address" label="Dirección fiscal" />
            <x-ui.form.input wire:model="ubigeo" inputmode="numeric" maxlength="6" label="Ubigeo (6 dígitos)" placeholder="150101" />
            <x-ui.form.input wire:model="department" label="Departamento" />
            <x-ui.form.input wire:model="province" label="Provincia" />
            <x-ui.form.input wire:model="district" label="Distrito" />
        </div>

        @if ($provider === 'sunat_direct')
        <h3 class="mt-8 mb-1 text-lg font-bold text-text">Acceso a SUNAT</h3>
        <p class="mb-4 text-sm text-text-muted">
            Solo para producción. Crea un usuario secundario en SOL con permiso de emisión electrónica.
            La clave y el certificado se guardan cifrados y no se vuelven a mostrar.
        </p>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <x-ui.form.input wire:model="sol_user" label="Usuario SOL secundario" autocomplete="off" />
            <x-ui.form.input wire:model="sol_password" type="password" autocomplete="new-password"
                label="{{ $hasPassword ? 'Clave SOL (guardada; escribe para cambiarla)' : 'Clave SOL' }}" />

            <div>
                <label for="certificateFile" class="block text-sm font-medium text-text-muted mb-1">Certificado digital (.pfx, .p12 o .pem)</label>
                <input id="certificateFile" type="file" wire:model="certificateFile" accept=".pfx,.p12,.pem"
                    class="mt-1 block w-full text-sm text-text file:mr-3 file:rounded-md file:border-0 file:bg-brand file:px-3 file:py-2 file:text-white">
                @error('certificateFile') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-text-muted">
                    @if ($certificateExpiresAt)
                        Certificado cargado; vence el {{ $certificateExpiresAt->format('d/m/Y') }}.
                    @else
                        Sin certificado cargado.
                    @endif
                </p>
            </div>
            <x-ui.form.input wire:model="certificatePassword" type="password" autocomplete="off" label="Contraseña del certificado" />
        </div>

        @endif

        <h3 class="mt-8 mb-1 text-lg font-bold text-text">Series</h3>
        <p class="mb-4 text-sm text-text-muted">El número de cada comprobante sigue solo. Una serie que ya emitió no se puede renombrar.
            Con Nubefact, las series deben estar creadas también en tu cuenta de Nubefact.</p>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach ($seriesRows as $row)
                <div>
                    <x-ui.form.input wire:model="series.{{ $row->id }}" maxlength="4"
                        label="{{ \App\Modules\Fiscal\Domain\Enums\DocumentType::from($row->document_type)->label() }} — último número: {{ $row->last_number }}" />
                </div>
            @endforeach
        </div>

        @error('enabled') <p class="mt-6 text-sm text-danger">{{ $message }}</p> @enderror
        @error('environment') <p class="mt-2 text-sm text-danger">{{ $message }}</p> @enderror
        @error('provider') <p class="mt-2 text-sm text-danger">{{ $message }}</p> @enderror

        <div class="mt-8 flex justify-end">
            <x-ui.button type="submit" variant="primary">Guardar</x-ui.button>
        </div>
    </x-ui.form>
</div>
