@props([
    'title' => null,
    'description' => null,
    'padding' => true,
])

{{--
    Card container. Use everywhere the page needs a grouped surface.

        <x-card title="Recent prompts" description="Latest 5 across all platforms.">
            <x-slot:actions>
                <x-button size="sm" variant="ghost" href="...">View all</x-button>
            </x-slot>

            ...body content...

            <x-slot:footer>
                ... optional footer ...
            </x-slot>
        </x-card>

    Set `:padding="false"` if you're putting a table or other
    edge-to-edge content inside; otherwise the default padding is
    applied to the body slot.
--}}

<div {{ $attributes->merge(['class' => 'bg-white border border-slate-200 rounded-xl shadow-soft overflow-hidden']) }}>
    @if ($title || $description || isset($actions))
        <header class="flex items-start justify-between gap-4 px-6 py-4 border-b border-slate-100">
            <div class="min-w-0">
                @if ($title)
                    <h3 class="text-base font-semibold text-slate-900 truncate">{{ $title }}</h3>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-sm text-slate-500">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="shrink-0 flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div @class(['px-6 py-5' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-6 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $footer }}
        </div>
    @endisset
</div>
