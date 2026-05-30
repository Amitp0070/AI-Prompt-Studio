@props([
    'title' => '',
    'description' => null,
])

{{--
    Topbar slot content for any page.

        <x-page-header title="Prompts" description="Manage your AI prompts.">
            <x-slot:actions>
                <x-button href="..." icon="plus">Generate prompt</x-button>
            </x-slot>
        </x-page-header>
--}}

<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3']) }}>
    <div class="min-w-0">
        <h1 class="text-xl font-semibold text-slate-900 truncate">{{ $title }}</h1>
        @if ($description)
            <p class="mt-0.5 text-sm text-slate-500">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="shrink-0 flex items-center gap-2 flex-wrap">{{ $actions }}</div>
    @endisset
</div>
