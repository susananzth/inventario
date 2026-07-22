<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 p-10 bg-surface-elevated rounded-xl ring-1 ring-border shadow-sm">
        <div>
            <h2 class="mt-6 text-center text-3xl font-bold tracking-tight text-text">
                Restablecer Contraseña
            </h2>
            <p class="mt-2 text-center text-sm text-text-muted">
                Ingresa tu nueva contraseña a continuación
            </p>
        </div>

        <x-ui.form submit="submit">
            <input type="hidden" wire:model="token">

            <div class="space-y-4">
                <x-ui.form.input wire:model="email" type="email" label="Correo Electrónico" required autocomplete="email" />
                <x-ui.form.input wire:model="password" type="password" label="Nueva Contraseña" required placeholder="••••••••" />
                <x-ui.form.input wire:model="password_confirmation" type="password" label="Confirmar Nueva Contraseña" required placeholder="••••••••" />
            </div>

            <div>
                <x-ui.button type="submit" variant="primary" class="w-full flex justify-center mt-4">
                    Restablecer Contraseña
                </x-ui.button>
            </div>
        </x-ui.form>
    </div>
</div>
