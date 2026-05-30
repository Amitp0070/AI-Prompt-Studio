@props([
    'href',
    'icon' => null,
    'active' => false,
])

@php
    $base = 'group flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition relative';
    $state = $active
        ? 'bg-slate-800 text-white'
        : 'text-slate-300 hover:bg-slate-800/60 hover:text-white';
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => $base.' '.$state]) }}>
    @if ($active)
        {{-- 2px brand accent bar pinned to the left edge --}}
        <span class="absolute inset-y-1.5 left-0 w-0.5 rounded-r bg-brand-500" aria-hidden="true"></span>
    @endif

    @if ($icon)
        <x-icon :name="$icon" class="w-5 h-5 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
    @endif

    <span class="truncate">{{ $slot }}</span>
</a>
