@props([
    'variant' => 'primary',  // primary | secondary | ghost | danger
    'size' => 'md',          // sm | md
    'href' => null,
    'icon' => null,          // optional <x-icon name=> rendered before slot
    'iconAfter' => null,     // optional icon rendered after slot
    'type' => 'submit',
])

@php
    // Variant -> class map. Keep colours sourced from the brand
    // alias so a re-brand only touches tailwind.config.js.
    $variants = [
        'primary'   => 'bg-slate-900 text-white hover:bg-slate-800 active:bg-slate-950 shadow-soft',
        'secondary' => 'bg-white text-slate-900 border border-slate-200 hover:bg-slate-50 active:bg-slate-100 shadow-soft',
        'ghost'     => 'bg-transparent text-slate-700 hover:bg-slate-100 active:bg-slate-200',
        'danger'    => 'bg-rose-600 text-white hover:bg-rose-500 active:bg-rose-700 shadow-soft',
    ];

    $sizes = [
        'sm' => 'h-8 px-3 text-xs gap-1.5',
        'md' => 'h-10 px-4 text-sm gap-2',
    ];

    $iconSize = $size === 'sm' ? 'w-4 h-4' : 'w-4 h-4';

    $base = 'inline-flex items-center justify-center font-medium rounded-md transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/40 focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none whitespace-nowrap';

    $classes = trim($base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" :class="$iconSize" />@endif
        <span>{{ $slot }}</span>
        @if ($iconAfter)<x-icon :name="$iconAfter" :class="$iconSize" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" :class="$iconSize" />@endif
        <span>{{ $slot }}</span>
        @if ($iconAfter)<x-icon :name="$iconAfter" :class="$iconSize" />@endif
    </button>
@endif
