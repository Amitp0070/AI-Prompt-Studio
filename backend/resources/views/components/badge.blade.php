@props([
    'variant' => 'neutral', // success | warning | danger | info | neutral
    'dot' => false,
])

@php
    $variants = [
        'success' => ['pill' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200', 'dot' => 'bg-emerald-500'],
        'warning' => ['pill' => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-200',  'dot' => 'bg-amber-500'],
        'danger'  => ['pill' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200',     'dot' => 'bg-rose-500'],
        'info'    => ['pill' => 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-200',         'dot' => 'bg-sky-500'],
        'neutral' => ['pill' => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200', 'dot' => 'bg-slate-400'],
    ];

    $v = $variants[$variant] ?? $variants['neutral'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-medium ' . $v['pill']]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $v['dot'] }}"></span>
    @endif
    <span>{{ $slot }}</span>
</span>
