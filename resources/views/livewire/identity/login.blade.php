<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 p-10 bg-surface-elevated rounded-xl ring-1 ring-border shadow-sm">
        <div>
            <h2 class="mt-6 text-center text-3xl font-bold tracking-tight text-text">
                Iniciar Sesión
            </h2>
            <p class="mt-2 text-center text-sm text-text-muted">
                Ingresa tus credenciales para acceder a InvexPyme
            </p>
        </div>

        @if (session()->has('status'))
            <div class="rounded-lg bg-success-soft p-4 text-sm text-text">
                {{ session('status') }}
            </div>
        @endif

        <x-ui.form submit="submit">
            <div class="space-y-4">
                <x-ui.form.input wire:model="email" type="email" label="Correo Electrónico" required autocomplete="email" placeholder="tu@ejemplo.com" />

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="password" class="block text-sm font-medium text-text">
                            Contraseña
                        </label>
                        <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand hover:text-brand-hover transition-colors">
                            ¿Olvidaste tu contraseña?
                        </a>
                    </div>
                    <x-ui.form.input wire:model="password" type="password" required autocomplete="current-password" placeholder="••••••••" />
                </div>

                <div class="flex items-center">
                    <input 
                        id="remember" 
                        type="checkbox" 
                        wire:model="remember"
                        class="h-4 w-4 text-brand border-border rounded focus:ring-brand"
                    >
                    <label for="remember" class="ml-2 block text-sm text-text-muted select-none">
                        Recordar mi sesión
                    </label>
                </div>
            </div>

            <div>
                <x-ui.button type="submit" variant="primary" class="w-full flex justify-center mt-2 group relative">
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <!-- Icono de Seguridad -->
                        <svg class="h-5 w-5 text-brand-soft group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    </span>
                    Acceder
                </x-ui.button>
            </div>
        </x-ui.form>

        @if (\App\Modules\Identity\Infrastructure\Http\Livewire\RegisterBusiness::isOpen())
            <p class="text-center text-sm text-text-muted">
                ¿Tienes un negocio y aún no tienes cuenta?
                <a href="{{ route('register') }}" class="font-medium text-brand hover:text-brand-hover">Regístralo aquí</a>
            </p>
        @endif
    </div>
</div>
