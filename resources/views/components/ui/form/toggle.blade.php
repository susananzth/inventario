@props(['label' => null, 'model' => null])
@php
    $modelAttr = $model ?? $attributes->whereStartsWith('wire:model')->first();
@endphp
<div class="flex items-center">
    <label class="relative inline-flex items-center cursor-pointer">
        <input 
            type="checkbox" 
            id="{{ $attributes->get('id', $modelAttr) }}"
            {{ $attributes->merge(['class' => 'sr-only peer']) }}
        >
        <div class="w-11 h-6 bg-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand"></div>
        @if($label)
            <span class="ml-3 text-sm font-medium text-text">{{ $label }}</span>
        @endif
    </label>
</div>
@if($modelAttr)
    @error($modelAttr)
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
@endif
