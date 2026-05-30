<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Dashboard') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Stats grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Prompts</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $stats['prompts'] }}</p>
                    <a href="{{ route('prompts.create') }}" class="mt-3 inline-block text-sm text-indigo-600 hover:text-indigo-900">+ Generate prompt</a>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Social accounts</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $stats['social_accounts'] }}</p>
                    <a href="{{ route('social-accounts.index') }}" class="mt-3 inline-block text-sm text-indigo-600 hover:text-indigo-900">Manage</a>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Active schedules</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $stats['schedules'] }}</p>
                    <a href="{{ route('schedules.index') }}" class="mt-3 inline-block text-sm text-indigo-600 hover:text-indigo-900">Manage</a>
                </div>
            </div>

            {{-- Recent activity --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-medium text-gray-900">Recent prompts</h3>
                    @if ($recent_prompts->isEmpty())
                        <p class="mt-3 text-sm text-gray-500">No prompts yet. <a href="{{ route('prompts.create') }}" class="text-indigo-600 hover:text-indigo-900">Generate your first one</a>.</p>
                    @else
                        <ul class="mt-3 divide-y divide-gray-100">
                            @foreach ($recent_prompts as $prompt)
                                <li class="py-2 flex justify-between items-baseline">
                                    <a href="{{ route('prompts.show', $prompt) }}" class="text-sm text-indigo-600 hover:text-indigo-900 truncate mr-3">{{ $prompt->title ?: '(no title)' }}</a>
                                    <span class="text-xs text-gray-400 whitespace-nowrap">{{ $prompt->created_at?->diffForHumans() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-medium text-gray-900">Recent posts</h3>
                    @if ($recent_logs->isEmpty())
                        <p class="mt-3 text-sm text-gray-500">No posts yet. Connect a <a href="{{ route('social-accounts.index') }}" class="text-indigo-600 hover:text-indigo-900">social account</a> first.</p>
                    @else
                        <ul class="mt-3 divide-y divide-gray-100">
                            @foreach ($recent_logs as $log)
                                <li class="py-2 flex justify-between items-baseline">
                                    <span class="text-sm text-gray-700 truncate mr-3">
                                        <span class="font-medium">{{ ucfirst($log->platform) }}</span>
                                        @if ($log->status->value === 'success')
                                            <span class="ml-2 inline-block text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-800">success</span>
                                        @else
                                            <span class="ml-2 inline-block text-xs px-2 py-0.5 rounded-full bg-red-100 text-red-800">failed</span>
                                        @endif
                                    </span>
                                    <span class="text-xs text-gray-400 whitespace-nowrap">{{ $log->created_at?->diffForHumans() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
