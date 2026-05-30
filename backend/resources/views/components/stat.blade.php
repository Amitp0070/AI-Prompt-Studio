@props([
    'label' => '',
    'value' => '0',
    'icon' => null,
    'href' => null,           // optional click-through
    'cta' => null,            // optional small action label below value
    'iconColor' => 'text-brand-600',
])

@php
    $tag = $href ? 'a' : 'div';
    $clickable = $href ? 'transition hover:border-slate-300 hover:shadow-soft-lg' : '';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'group block bg-white border border-slate-200 rounded-xl shadow-soft p-5 ' . $clickable]) }}>

    <div class="flex items-center gap-3">
        @if ($icon)
            <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-brand-50 {{ $iconColor }}">
                <x-icon :name="$icon" class="w-5 h-5" />
            </span>
        @endif
        <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
    </div>

    <p class="mt-3 text-3xl font-semibold text-slate-900 tracking-tight">{{ $value }}</p>

    @if ($cta)
        <p class="mt-2 text-xs text-brand-600 group-hover:text-brand-700 inline-flex items-center gap-1">
            {{ $cta }}
            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
        </p>
    @endif
</{{ $tag }}>
