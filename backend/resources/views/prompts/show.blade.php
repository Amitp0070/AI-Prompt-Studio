<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $prompt->title ?: __('Prompt') }}</h2>
            <a href="{{ route('prompts.index') }}" class="text-sm text-gray-600 hover:text-gray-900">&larr; All prompts</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded">{{ session('status') }}</div>
            @endif

            {{-- Prompt body --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <p class="text-xs text-gray-400">Generated {{ $prompt->created_at?->diffForHumans() }} &middot; status {{ $prompt->status->value }}</p>
                <p class="mt-4 whitespace-pre-wrap text-gray-900">{{ $prompt->content }}</p>
            </div>

            {{-- Post log timeline --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-medium text-gray-900">Post log</h3>
                @if ($logs->isEmpty())
                    <p class="mt-3 text-sm text-gray-500">No posts yet. Jobs queue immediately on generation; ensure <code>php artisan queue:work</code> is running.</p>
                @else
                    <ul class="mt-3 space-y-3">
                        @foreach ($logs as $log)
                            <li class="border-l-2 pl-3 {{ $log->status->value === 'success' ? 'border-green-400' : 'border-red-400' }}">
                                <div class="text-sm">
                                    <span class="font-medium">{{ ucfirst($log->platform) }}</span>
                                    @if ($log->status->value === 'success')
                                        <span class="ml-2 inline-block text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-800">success</span>
                                    @else
                                        <span class="ml-2 inline-block text-xs px-2 py-0.5 rounded-full bg-red-100 text-red-800">failed</span>
                                    @endif
                                    <span class="ml-2 text-xs text-gray-400">{{ $log->created_at?->diffForHumans() }}</span>
                                </div>
                                @if ($log->response)
                                    <pre class="mt-1 text-xs text-gray-500 whitespace-pre-wrap break-all">{{ \Illuminate\Support\Str::limit($log->response, 300) }}</pre>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="flex justify-end">
                <form method="POST" action="{{ route('prompts.destroy', $prompt) }}" onsubmit="return confirm('Delete this prompt? Post logs will also be removed.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center px-3 py-2 border border-transparent text-xs font-medium rounded text-red-600 hover:bg-red-50">Delete prompt</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
