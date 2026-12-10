@props(['type' => 'button', 'variant' => 'primary', 'href' => null])

@php
    $baseClasses = 'inline-flex items-center justify-center px-4 py-2 border text-sm font-medium rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors';
    
    $variants = [
        'primary' => 'border-transparent text-white bg-brand hover:bg-brand-hover focus:ring-brand',
        'secondary' => 'border-border text-text bg-surface hover:bg-surface-muted focus:ring-brand',
        'danger' => 'border-transparent text-white bg-danger hover:bg-red-700 focus:ring-danger',
        'ghost' => 'border-transparent bg-transparent text-brand hover:text-brand-hover shadow-none !p-0 focus:ring-0',
    ];

    $classes = $baseClasses . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
