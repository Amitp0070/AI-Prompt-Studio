<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Social accounts') }}</h2>
            <a href="{{ route('social-accounts.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + Connect account
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($accounts->isEmpty())
                    <div class="p-12 text-center text-gray-500">
                        No social accounts yet. <a href="{{ route('social-accounts.create') }}" class="text-indigo-600 hover:text-indigo-900">Connect one</a> to start posting.
                    </div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Platform</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Page / URN</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Added</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($accounts as $account)
                                <tr>
                                    <td class="px-6 py-3 text-sm text-gray-900 capitalize">{{ $account->platform }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-700">
                                        @if ($account->platform === 'linkedin')
                                            <code class="text-xs">{{ $account->author_urn ?: '— missing —' }}</code>
                                        @else
                                            <code class="text-xs">{{ $account->page_id ?: '—' }}</code>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-sm text-gray-500">{{ $account->created_at?->diffForHumans() }}</td>
                                    <td class="px-6 py-3 text-right text-sm space-x-3">
                                        <a href="{{ route('social-accounts.edit', $account) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                        <form method="POST" action="{{ route('social-accounts.destroy', $account) }}" onsubmit="return confirm('Disconnect this account?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900">Disconnect</button>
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
