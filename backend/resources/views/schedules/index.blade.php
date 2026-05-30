<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Schedules') }}</h2>
            <a href="{{ route('schedules.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + New schedule
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($schedules->isEmpty())
                    <div class="p-12 text-center text-gray-500">
                        No schedules yet. <a href="{{ route('schedules.create') }}" class="text-indigo-600 hover:text-indigo-900">Create one</a> to auto-post a prompt at a fixed time each day.
                    </div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Prompt</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Active</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($schedules as $schedule)
                                <tr>
                                    <td class="px-6 py-3 text-sm text-gray-900">
                                        @if ($schedule->prompt)
                                            <a href="{{ route('prompts.show', $schedule->prompt) }}" class="text-indigo-600 hover:text-indigo-900">{{ $schedule->prompt->title ?: '(no title)' }}</a>
                                        @else
                                            <span class="text-gray-400 italic">(prompt deleted)</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-sm text-gray-700">{{ \Illuminate\Support\Str::of($schedule->post_time)->before(':', 5) }}</td>
                                    <td class="px-6 py-3 text-sm">
                                        @if ($schedule->is_active)
                                            <span class="inline-block px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-800">on</span>
                                        @else
                                            <span class="inline-block px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-600">off</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-right text-sm space-x-3">
                                        <a href="{{ route('schedules.edit', $schedule) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                        <form method="POST" action="{{ route('schedules.destroy', $schedule) }}" onsubmit="return confirm('Delete this schedule?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
