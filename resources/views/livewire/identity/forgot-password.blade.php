<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 p-10 bg-surface-elevated rounded-xl ring-1 ring-border shadow-sm">
        <div>
            <h2 class="mt-6 text-center text-3xl font-bold tracking-tight text-text">
                Recuperar Contraseña
            </h2>
            <p class="mt-2 text-center text-sm text-text-muted">
                Ingresa tu correo y te enviaremos un enlace de restauración
            </p>
        </div>

        @if ($status)
            <div class="rounded-lg bg-success-soft p-4 text-sm text-text">
                {{ $status }}
            </div>
        @endif

        <x-ui.form submit="submit">
            <div>
                <x-ui.form.input wire:model="email" type="email" label="Correo Electrónico" required autocomplete="email" placeholder="tu@ejemplo.com" />
            </div>

            <div class="flex flex-col gap-3 mt-4">
                <x-ui.button type="submit" variant="primary" class="w-full flex justify-center">
                    Enviar Enlace
                </x-ui.button>
                <a href="{{ route('login') }}" class="w-full text-center text-sm font-medium text-brand hover:text-brand-hover transition-colors">
                    Regresar al login
                </a>
            </div>
        </x-ui.form>
    </div>
</div>
