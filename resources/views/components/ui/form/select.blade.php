@props(['label' => null, 'model' => null])
@php
    $modelAttr = $model ?? $attributes->whereStartsWith('wire:model')->first();
@endphp
<div>
    @if($label)
        <label for="{{ $attributes->get('id', $modelAttr) }}" class="block text-sm font-medium text-text-muted mb-1">
            {{ $label }}
        </label>
    @endif
    <select 
        id="{{ $attributes->get('id', $modelAttr) }}"
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-md border-border bg-surface text-text shadow-sm focus:border-brand focus:ring-brand sm:text-sm px-3 pr-10 py-2 border']) }}
    >
        {{ $slot }}
    </select>
    @if($modelAttr)
        @error($modelAttr)
            <p class="mt-1 text-sm text-danger">{{ $message }}</p>
        @enderror
    @endif
</div>
