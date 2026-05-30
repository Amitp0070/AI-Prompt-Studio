<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Connect a social account') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('social-accounts.store') }}" x-data="{ platform: '{{ old('platform', 'facebook') }}' }">
                    @csrf
                    @include('social-accounts._form', ['mode' => 'create', 'account' => null])

                    <div class="mt-6 flex items-center gap-4">
                        <x-primary-button>{{ __('Connect') }}</x-primary-button>
                        <a href="{{ route('social-accounts.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
