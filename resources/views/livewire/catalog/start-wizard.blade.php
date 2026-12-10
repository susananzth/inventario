<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-black text-text">Empieza a vender en 3 pasos</h1>
        <p class="text-text-muted mt-1">Sin complicarte: configura tu negocio, agrega productos y abre la caja.</p>
    </div>

    @if ($loaded)
        <div class="rounded-xl bg-success-soft p-4 font-bold text-success border border-success/30">{{ $loaded }}</div>
    @endif

    <ol class="space-y-4">
        <li class="rounded-xl bg-surface-elevated ring-1 ring-border p-4 flex items-center gap-4">
            <span class="h-8 w-8 shrink-0 rounded-full bg-success text-white flex items-center justify-center font-bold">1</span>
            <div class="flex-1">
                <p class="font-bold text-text">Datos de tu negocio</p>
                <p class="text-sm text-text-muted">Nombre, moneda e impuesto.</p>
            </div>
            @if (Route::has('company.settings'))
                <a href="{{ route('company.settings') }}" class="text-brand font-bold">Revisar</a>
            @endif
        </li>

        <li class="rounded-xl bg-surface-elevated ring-1 ring-border p-4 space-y-3">
            <div class="flex items-center gap-4">
                <span class="h-8 w-8 shrink-0 rounded-full {{ $hasProducts ? 'bg-success' : 'bg-brand' }} text-white flex items-center justify-center font-bold">2</span>
                <div class="flex-1">
                    <p class="font-bold text-text">Tus productos</p>
                    <p class="text-sm text-text-muted">Carga ejemplos de tu rubro para probar, o crea los tuyos.</p>
                </div>
                <a href="{{ route('catalog.products.create') }}" class="text-brand font-bold">Crear uno</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                @foreach ($rubros as $key => $rubro)
                    <button type="button" wire:click="loadSamples('{{ $key }}')" wire:loading.attr="disabled"
                            class="rounded-xl border border-border bg-surface py-3 font-bold text-text hover:border-brand">
                        {{ $rubro['label'] }}
                    </button>
                @endforeach
            </div>
        </li>

        <li class="rounded-xl bg-surface-elevated ring-1 ring-border p-4 flex items-center gap-4">
            <span class="h-8 w-8 shrink-0 rounded-full {{ $hasOpenSession ? 'bg-success' : 'bg-brand' }} text-white flex items-center justify-center font-bold">3</span>
            <div class="flex-1">
                <p class="font-bold text-text">Abre la caja y vende</p>
                <p class="text-sm text-text-muted">Se abre desde la pantalla de venta.</p>
            </div>
            <a href="{{ route('sales.pos') }}" class="rounded-xl bg-brand text-white font-bold px-4 py-2">Vender</a>
        </li>
    </ol>
</div>
