<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <h1 class="text-2xl font-bold text-text">Importar productos (CSV)</h1>
        <a href="{{ route('catalog.products') }}" class="text-brand font-bold">Volver</a>
    </div>

    @if ($result)
        <div class="rounded-xl bg-success-soft p-4 font-bold text-success border border-success/30">{{ $result }}</div>
    @endif

    <div class="rounded-xl bg-surface-elevated ring-1 ring-border p-4 space-y-3 text-sm text-text-muted">
        <p>Primera fila con los nombres de columna. Obligatorias: <b class="text-text">nombre</b> y <b class="text-text">precio</b>.
            Opcionales: <b class="text-text">categoria</b>, <b class="text-text">costo</b>, <b class="text-text">codigo_barras</b>, <b class="text-text">sku</b>.</p>
        <p>Se aceptan comas o punto y coma, y decimales con coma o punto. Máximo {{ \App\Modules\Catalog\Application\Actions\ImportProductsCsvAction::MAX_ROWS }} filas.</p>
    </div>

    <form wire:submit="analyze" class="space-y-3">
        <input type="file" wire:model="file" accept=".csv,.txt" class="block w-full text-text" />
        @error('file') <span class="text-danger text-sm block">{{ $message }}</span> @enderror
        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="analyze,file" class="font-bold">Revisar archivo</x-ui.button>
    </form>

    @if ($analyzed)
        <div class="rounded-xl bg-surface-elevated ring-1 ring-border p-4 space-y-3">
            <p class="text-text"><b class="text-success">{{ count($valid) }}</b> filas listas · <b class="{{ $errorsByLine ? 'text-danger' : 'text-text' }}">{{ count($errorsByLine) }}</b> con problemas</p>

            @if ($errorsByLine)
                <ul class="max-h-64 overflow-y-auto space-y-1 text-sm">
                    @foreach ($errorsByLine as $error)
                        <li class="rounded-lg bg-danger-soft text-danger px-3 py-2">Línea {{ $error['line'] }}: {{ $error['message'] }}</li>
                    @endforeach
                </ul>
                <p class="text-xs text-text-muted">Las filas con problemas no se importan. Corrígelas en el archivo y súbelo de nuevo, o importa solo las listas.</p>
            @endif

            @if ($valid)
                <x-ui.button wire:click="import" wire:loading.attr="disabled" wire:target="import" class="font-bold">Importar {{ count($valid) }} productos</x-ui.button>
            @endif
        </div>
    @endif
</div>
