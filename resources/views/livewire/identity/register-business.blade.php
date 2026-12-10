<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 p-10 bg-surface-elevated rounded-xl ring-1 ring-border shadow-sm">
        <div>
            <h2 class="mt-6 text-center text-3xl font-bold tracking-tight text-text">
                Registra tu negocio
            </h2>
            <p class="mt-2 text-center text-sm text-text-muted">
                Crea tu cuenta y empieza a vender en minutos
            </p>
        </div>

        <x-ui.form submit="submit">
            <div class="space-y-4">
                <x-ui.form.input wire:model="business_name" label="Nombre del negocio" required placeholder="Bodega Doña Rosa" />

                <x-ui.form.select wire:model="country" label="País">
                    <option value="PE">Perú</option>
                    <option value="VE">Venezuela</option>
                    <option value="OTRO">Otro</option>
                </x-ui.form.select>

                <x-ui.form.input wire:model="name" label="Tu nombre" required autocomplete="name" />
                <x-ui.form.input wire:model="email" type="email" label="Correo electrónico" required autocomplete="email" placeholder="tu@ejemplo.com" />
                <x-ui.form.input wire:model="password" type="password" label="Contraseña" required autocomplete="new-password" />
                <x-ui.form.input wire:model="password_confirmation" type="password" label="Repite la contraseña" required autocomplete="new-password" />
            </div>

            <x-ui.button type="submit" variant="primary" class="w-full flex justify-center mt-2">
                Crear mi negocio
            </x-ui.button>

            <p class="text-center text-sm text-text-muted">
                ¿Ya tienes cuenta?
                <a href="{{ route('login') }}" class="font-medium text-brand hover:text-brand-hover">Inicia sesión</a>
            </p>
        </x-ui.form>
    </div>
</div>
