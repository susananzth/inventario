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
                <label for="email" class="block text-sm font-medium text-text">
                    Correo Electrónico
                </label>
                <input 
                    id="email" 
                    type="email" 
                    wire:model="email" 
                    required 
                    autocomplete="email" 
                    placeholder="tu@ejemplo.com"
                    class="mt-1 block w-full px-3 py-2 border border-border rounded-lg ring-1 ring-border focus:outline-none focus:ring-2 focus:ring-brand bg-surface-elevated text-text text-sm {{ $errors->has('email') ? 'border-danger ring-danger' : '' }}"
                >
                @error('email')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-3">
                <button 
                    type="submit" 
                    class="w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-brand hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand transition-all cursor-pointer"
                >
                    Enviar Enlace
                </button>
                <a href="{{ route('login') }}" class="w-full text-center text-sm font-medium text-brand hover:text-brand-hover transition-colors">
                    Regresar al login
                </a>
            </div>
        </x-ui.form>
    </div>
</div>
