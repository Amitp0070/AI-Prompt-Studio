<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Prompts') }}</h2>
            <a href="{{ route('prompts.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + Generate prompt
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($prompts->isEmpty())
                    <div class="p-12 text-center text-gray-500">
                        No prompts yet. <a href="{{ route('prompts.create') }}" class="text-indigo-600 hover:text-indigo-900">Generate your first one</a>.
                    </div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Topic</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($prompts as $prompt)
                                <tr>
                                    <td class="px-6 py-3 text-sm text-gray-900">
                                        <a href="{{ route('prompts.show', $prompt) }}" class="text-indigo-600 hover:text-indigo-900">{{ $prompt->title ?: '(no title)' }}</a>
                                    </td>
                                    <td class="px-6 py-3 text-sm">
                                        <span class="inline-block px-2 py-0.5 rounded-full text-xs {{ $prompt->status->value === 'posted' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">{{ $prompt->status->value }}</span>
                                    </td>
                                    <td class="px-6 py-3 text-sm text-gray-500">{{ $prompt->created_at?->diffForHumans() }}</td>
                                    <td class="px-6 py-3 text-right text-sm">
                                        <form method="POST" action="{{ route('prompts.destroy', $prompt) }}" onsubmit="return confirm('Delete this prompt? Post logs will also be removed.')" class="inline">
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

            @if ($prompts->hasPages())
                <div class="mt-4">{{ $prompts->links() }}</div>
            @endif

        </div>
    </div>
</x-app-layout>
