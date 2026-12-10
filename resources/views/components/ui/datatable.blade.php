@props([
    'headers' => [],
    'sortColumn' => null,
    'sortDirection' => null,
])

<div class="space-y-4">
    <!-- Barra superior de búsqueda/filtros -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
        <div class="relative flex-1 max-w-sm">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-text-muted">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </span>
            <input 
                type="search" 
                wire:model.live.debounce.300ms="search" 
                placeholder="Buscar..." 
                class="w-full pl-10 pr-4 py-2 border border-border rounded-lg ring-1 ring-border focus:outline-none focus:ring-2 focus:ring-brand bg-surface-elevated text-text text-sm"
            />
        </div>
        
        @if(isset($actions))
            <div class="flex items-center gap-2 self-end sm:self-auto">
                {{ $actions }}
            </div>
        @endif
    </div>

    <!-- Contenedor de la tabla -->
    <div class="overflow-x-auto rounded-xl ring-1 ring-border shadow-sm bg-surface-elevated max-sm:ring-0 max-sm:shadow-none max-sm:bg-transparent"
         x-data="{
            label() {
                const heads = [...this.$el.querySelectorAll('thead th')].map(th => th.innerText.trim());
                this.$el.querySelectorAll('tbody tr').forEach(tr => [...tr.children].forEach((td, i) => {
                    if (td.dataset.label !== (heads[i] ?? '')) td.dataset.label = heads[i] ?? '';
                }));
            }
         }"
         x-init="label(); new MutationObserver(() => label()).observe($el.querySelector('tbody'), { childList: true, subtree: true })">
        <table class="stack-table w-full text-left border-collapse text-sm">
            <thead class="bg-surface-muted text-text-muted text-xs font-semibold uppercase tracking-wide border-b border-border">
                <tr>
                    @foreach($headers as $header)
                        <th scope="col" class="px-6 py-4">
                            @if(isset($header['sort']))
                                <button 
                                    type="button"
                                    wire:click="sortBy('{{ $header['sort'] }}')" 
                                    class="inline-flex items-center gap-1 hover:text-text focus:outline-none font-semibold uppercase tracking-wide"
                                >
                                    <span>{{ $header['label'] }}</span>
                                    @if($sortColumn === $header['sort'])
                                        @if($sortDirection === 'asc')
                                            <svg class="w-4 h-4 text-brand" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                                        @else
                                            <svg class="w-4 h-4 text-brand" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                        @endif
                                    @else
                                        <svg class="w-4 h-4 opacity-30 hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path></svg>
                                    @endif
                                </button>
                            @else
                                <span>{{ $header['label'] }}</span>
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-border bg-surface-elevated">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    @if(isset($pagination))
        <div class="mt-4">
            {{ $pagination }}
        </div>
    @endif
</div>
