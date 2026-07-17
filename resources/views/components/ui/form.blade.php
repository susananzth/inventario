@props(['submit'])

<form 
    wire:submit="{{ $submit }}" 
    x-data="{
        init() {
            this.$watch('$wire.__instance.errors', errors => {
                if (errors && Object.keys(errors).length > 0) {
                    this.$nextTick(() => {
                        const firstError = this.$el.querySelector('.text-danger, .border-danger, .ring-danger, [aria-invalid=true]');
                        if (firstError) {
                            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    });
                }
            });
        }
    }"
    {{ $attributes->merge(['class' => 'space-y-6 relative']) }}
>
    <!-- Barra de progreso de carga superior -->
    <div wire:loading.delay.longest class="absolute top-0 left-0 right-0 h-1 bg-brand overflow-hidden rounded-t-lg">
        <div class="h-full bg-brand-hover animate-pulse" style="width: 100%"></div>
    </div>

    {{ $slot }}
</form>
