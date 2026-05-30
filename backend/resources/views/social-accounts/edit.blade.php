<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Edit social account') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('social-accounts.update', $account) }}" x-data="{ platform: '{{ old('platform', $account->platform) }}' }">
                    @csrf
                    @method('PATCH')
                    @include('social-accounts._form', ['mode' => 'edit'])

                    <div class="mt-6 flex items-center gap-4">
                        <x-primary-button>{{ __('Save changes') }}</x-primary-button>
                        <a href="{{ route('social-accounts.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-sm font-medium text-red-700">Danger zone</h3>
                <p class="mt-2 text-sm text-gray-500">Disconnect this account. Existing post logs are kept.</p>
                <form method="POST" action="{{ route('social-accounts.destroy', $account) }}" onsubmit="return confirm('Disconnect this account?')" class="mt-3">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center px-3 py-2 border border-transparent text-xs font-medium rounded text-red-600 hover:bg-red-50">Disconnect</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
