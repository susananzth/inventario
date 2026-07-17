@props([
    'name' => 'confirm-modal'
])

<div 
    x-data="{ 
        isOpen: false,
        title: '',
        message: '',
        confirmAction: null,
        open(detail) {
            this.title = detail.title || '¿Confirmar Acción?';
            this.message = detail.message || 'Esta acción no se puede deshacer.';
            this.confirmAction = detail.action;
            this.isOpen = true;
        },
        confirm() {
            if (this.confirmAction) {
                if (this.confirmAction.method) {
                    $wire.call(this.confirmAction.method, this.confirmAction.payload);
                }
            }
            this.isOpen = false;
        }
    }"
    @open-confirm-modal.window="open($event.detail)"
    x-show="isOpen"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    style="display: none;"
    role="dialog"
    aria-modal="true"
>
    <!-- Background overlay -->
    <div 
        x-show="isOpen"
        x-transition:enter="transition-opacity ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" 
        @click="isOpen = false"
    ></div>

    <!-- Modal Content Panel -->
    <div 
        x-show="isOpen"
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        class="relative bg-surface-elevated rounded-xl shadow-xl max-w-md w-full border border-border p-6 overflow-hidden transform transition-all"
    >
        <!-- Icon and Header -->
        <div class="flex items-start gap-4">
            <div class="flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-danger-soft text-danger">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            
            <div class="flex-1">
                <h3 class="text-lg font-bold text-text" x-text="title"></h3>
                <div class="mt-2">
                    <p class="text-sm text-text-muted" x-text="message"></p>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="mt-6 flex justify-end gap-3">
            <button 
                type="button" 
                @click="isOpen = false" 
                class="px-4 py-2 border border-border rounded-lg text-sm font-medium text-text hover:bg-surface-muted transition-colors cursor-pointer bg-surface-elevated"
            >
                Cancelar
            </button>
            <button 
                type="button" 
                @click="confirm()" 
                class="px-4 py-2 bg-danger hover:bg-danger/90 text-white rounded-lg text-sm font-medium transition-colors cursor-pointer"
            >
                Confirmar
            </button>
        </div>
    </div>
</div>
