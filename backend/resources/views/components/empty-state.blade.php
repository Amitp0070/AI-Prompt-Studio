@props([
    'icon' => 'squares-plus',
    'title' => 'Nothing here yet',
    'description' => null,
])

{{--
    Consistent empty UI. Slot is the call-to-action area
    (one or more <x-button> elements).

        <x-empty-state icon="document-text" title="No prompts yet"
                       description="Generate your first AI prompt to get started.">
            <x-button href="..." icon="plus">Generate prompt</x-button>
        </x-empty-state>
--}}

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-16 px-6']) }}>
    <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-slate-400">
        <x-icon :name="$icon" class="w-6 h-6" />
    </span>
    <h3 class="mt-4 text-base font-semibold text-slate-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 text-sm text-slate-500 max-w-md">{{ $description }}</p>
    @endif

    @if (trim($slot))
        <div class="mt-6 flex items-center justify-center gap-2 flex-wrap">{{ $slot }}</div>
    @endif
</div>
