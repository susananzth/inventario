<div class="space-y-6">
    <div class="flex items-center justify-between border-b border-border pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Alertas de Stock</h1>
            <p class="text-sm text-text-muted">Monitoreo de umbrales máximos y mínimos de inventario proyectado.</p>
        </div>
    </div>

    @if($alerts->isEmpty())
        <div class="rounded-lg bg-surface-elevated p-8 text-center border border-border shadow-sm">
            <svg class="mx-auto h-12 w-12 text-text-muted mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <h3 class="text-lg font-medium text-text">Todo está en orden</h3>
            <p class="mt-1 text-sm text-text-muted">No hay productos operando fuera de sus umbrales permitidos.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($alerts as $alertData)
                @php
                    $isDanger = $alertData['type'] === 'min';
                    $bgClass = $isDanger ? 'bg-danger-soft border-danger/30' : 'bg-warning-soft border-warning/30';
                    $textClass = $isDanger ? 'text-danger' : 'text-warning';
                    $icon = $isDanger 
                        ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />'
                        : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />';
                @endphp

                <div class="rounded-xl border {{ $bgClass }} p-6 shadow-sm flex flex-col">
                    <div class="flex items-center justify-between mb-4">
                        <span class="inline-flex rounded-full bg-surface px-2.5 py-0.5 text-xs font-semibold {{ $textClass }}">
                            {{ $isDanger ? 'Bajo Stock Mínimo' : 'Excede Stock Máximo' }}
                        </span>
                        <svg class="w-6 h-6 {{ $textClass }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $icon !!}</svg>
                    </div>

                    <div class="flex-1">
                        <h4 class="text-base font-bold text-text truncate" title="{{ $alertData['rule']->variant->product->name }}">
                            {{ $alertData['rule']->variant->product->name }}
                        </h4>
                        <p class="text-sm text-text-muted mt-1 font-mono">{{ $alertData['rule']->variant->sku }}</p>
                        <p class="text-xs font-medium text-text mt-2 block bg-surface/50 rounded p-1.5 w-fit">
                            📌 {{ $alertData['rule']->branch->name }}
                        </p>
                    </div>

                    <div class="mt-6 pt-4 border-t border-black/5 dark:border-white/5 grid grid-cols-2 gap-4 text-sm">
                        <div class="flex flex-col">
                            <span class="text-text-muted text-xs">Stock Actual</span>
                            <span class="font-bold {{ $textClass }} text-lg">{{ number_format($alertData['current_stock'], 2) }}</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-text-muted text-xs">Umbral</span>
                            <span class="font-medium text-text mt-auto max-w-full truncate">
                                {{ $isDanger ? 'Mín: ' . number_format($alertData['rule']->min_stock, 2) : 'Máx: ' . number_format($alertData['rule']->max_stock, 2) }}
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
