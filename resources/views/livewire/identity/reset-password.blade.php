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
                        class="mt-1 block w-full px-3 py-2 border border-border rounded-lg ring-1 ring-border focus:outline-none focus:ring-2 focus:ring-brand bg-surface-elevated text-text text-sm {{ $errors->has('email') ? 'border-danger ring-danger' : '' }}"
                    >
                    @error('email')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-text">
                        Nueva Contraseña
                    </label>
                    <input 
                        id="password" 
                        type="password" 
                        wire:model="password" 
                        required 
                        placeholder="••••••••"
                        class="mt-1 block w-full px-3 py-2 border border-border rounded-lg ring-1 ring-border focus:outline-none focus:ring-2 focus:ring-brand bg-surface-elevated text-text text-sm {{ $errors->has('password') ? 'border-danger ring-danger' : '' }}"
                    >
                    @error('password')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-text">
                        Confirmar Nueva Contraseña
                    </label>
                    <input 
                        id="password_confirmation" 
                        type="password" 
                        wire:model="password_confirmation" 
                        required 
                        placeholder="••••••••"
                        class="mt-1 block w-full px-3 py-2 border border-border rounded-lg ring-1 ring-border focus:outline-none focus:ring-2 focus:ring-brand bg-surface-elevated text-text text-sm"
                    >
                </div>
            </div>

            <div>
                <button 
                    type="submit" 
                    class="w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-brand hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand transition-all cursor-pointer"
                >
                    Restablecer Contraseña
                </button>
            </div>
        </x-ui.form>
    </div>
</div>
