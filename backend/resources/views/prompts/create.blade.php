<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Generate a prompt') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            @if (session('error'))
                <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-800 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('prompts.store') }}">
                    @csrf

                    <div>
                        <x-input-label for="topic" :value="__('Topic')" />
                        <x-text-input id="topic" name="topic" type="text" class="mt-1 block w-full" :value="old('topic')" required autofocus placeholder="e.g. morning motivation" />
                        <x-input-error :messages="$errors->get('topic')" class="mt-2" />
                        <p class="mt-2 text-sm text-gray-500">3-200 characters. Gemini turns this into a social-media-ready post.</p>
                    </div>

                    <div class="mt-6 flex items-center gap-4">
                        <x-primary-button>{{ __('Generate') }}</x-primary-button>
                        <a href="{{ route('prompts.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                    </div>
                </form>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                After generation, one queued job per connected social account is dispatched.
                With <code>SOCIAL_POSTING_DRY_RUN=true</code> in local dev, no real social network is contacted.
            </p>
        </div>
    </div>
</x-app-layout>
