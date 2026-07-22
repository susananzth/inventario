@props(['label' => null, 'model' => null])
@php
    $modelAttr = $model ?? $attributes->whereStartsWith('wire:model')->first();
@endphp
<div class="flex items-center">
    <input 
        type="checkbox" 
        id="{{ $attributes->get('id', $modelAttr) }}"
        {{ $attributes->merge(['class' => 'h-4 w-4 bg-surface text-brand border-border rounded focus:ring-brand']) }}
    >
    @if($label)
        <label for="{{ $attributes->get('id', $modelAttr) }}" class="ml-2 block text-sm text-text-muted select-none">
            {{ $label }}
        </label>
    @endif
</div>
@if($modelAttr)
    @error($modelAttr)
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
@endif
