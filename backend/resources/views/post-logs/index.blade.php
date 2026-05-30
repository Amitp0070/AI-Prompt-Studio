<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Post logs') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- Filters --}}
            <form method="GET" action="{{ route('post-logs.index') }}" class="bg-white shadow-sm sm:rounded-lg p-4 grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                <div>
                    <label for="platform" class="block text-xs font-medium text-gray-500 uppercase">Platform</label>
                    <select id="platform" name="platform" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="">All</option>
                        @foreach (['facebook', 'instagram', 'linkedin'] as $p)
                            <option value="{{ $p }}" @selected($filters['platform'] === $p)>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="block text-xs font-medium text-gray-500 uppercase">Status</label>
                    <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="">All</option>
                        <option value="success" @selected($filters['status'] === 'success')>Success</option>
                        <option value="failed" @selected($filters['status'] === 'failed')>Failed</option>
                    </select>
                </div>
                <div>
                    <label for="from" class="block text-xs font-medium text-gray-500 uppercase">From</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                </div>
                <div>
                    <label for="to" class="block text-xs font-medium text-gray-500 uppercase">To</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="inline-flex justify-center items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase hover:bg-gray-700">Filter</button>
                    <a href="{{ route('post-logs.index') }}" class="inline-flex justify-center items-center px-4 py-2 border border-gray-300 rounded-md text-xs text-gray-600 uppercase hover:bg-gray-50">Reset</a>
                </div>
            </form>

            {{-- Results --}}
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($logs->isEmpty())
                    <div class="p-12 text-center text-gray-500">No post logs match the current filters.</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">When</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Platform</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Prompt</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Response</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="px-6 py-3 text-sm text-gray-500 whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-900 capitalize">{{ $log->platform }}</td>
                                    <td class="px-6 py-3 text-sm">
                                        @if ($log->status->value === 'success')
                                            <span class="inline-block px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-800">success</span>
                                        @else
                                            <span class="inline-block px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-800">failed</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-sm">
                                        @if ($log->prompt)
                                            <a href="{{ route('prompts.show', $log->prompt) }}" class="text-indigo-600 hover:text-indigo-900 truncate inline-block max-w-xs">{{ $log->prompt->title ?: '(no title)' }}</a>
                                        @else
                                            <span class="text-gray-400 italic">(deleted)</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-xs text-gray-500 max-w-md">
                                        <span class="truncate inline-block max-w-md align-middle">{{ \Illuminate\Support\Str::limit($log->response, 120) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @if ($logs->hasPages())
                <div>{{ $logs->links() }}</div>
            @endif

        </div>
    </div>
</x-app-layout>
