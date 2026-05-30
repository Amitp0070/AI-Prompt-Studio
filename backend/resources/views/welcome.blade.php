<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }} — AI-powered social posts</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-white text-gray-900">

        {{-- Top bar --}}
        <header class="w-full border-b border-gray-100">
            <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
                <span class="font-semibold text-lg">{{ config('app.name') }}</span>

                @if (Route::has('login'))
                    <nav class="flex items-center gap-2">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="inline-block px-4 py-1.5 border border-gray-300 hover:border-gray-900 rounded-sm text-sm">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="inline-block px-4 py-1.5 hover:bg-gray-50 rounded-sm text-sm">Log in</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-block px-4 py-1.5 bg-gray-900 text-white hover:bg-gray-800 rounded-sm text-sm">Get started</a>
                            @endif
                        @endauth
                    </nav>
                @endif
            </div>
        </header>

        {{-- Hero --}}
        <section class="max-w-6xl mx-auto px-6 py-20 lg:py-28">
            <div class="max-w-3xl">
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-gray-900">
                    Generate social posts with AI. Schedule them to ship on their own.
                </h1>
                <p class="mt-6 text-lg text-gray-600">
                    {{ config('app.name') }} turns a topic into a ready-to-post update, fans it out to
                    Facebook, Instagram, and LinkedIn, and re-runs the whole loop on the schedule you set —
                    so your social channels keep moving without you sitting at the keyboard.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="inline-block px-6 py-3 bg-gray-900 text-white rounded-md hover:bg-gray-800">Go to dashboard</a>
                    @else
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="inline-block px-6 py-3 bg-gray-900 text-white rounded-md hover:bg-gray-800">Create account</a>
                        @endif
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="inline-block px-6 py-3 border border-gray-300 text-gray-900 rounded-md hover:bg-gray-50">Log in</a>
                        @endif
                    @endauth
                </div>
            </div>
        </section>

        {{-- Feature grid --}}
        <section class="bg-gray-50 border-t border-gray-100">
            <div class="max-w-6xl mx-auto px-6 py-16 grid grid-cols-1 md:grid-cols-3 gap-8">

                <div>
                    <div class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Generate</div>
                    <h2 class="mt-2 text-xl font-semibold text-gray-900">A topic in, a post out</h2>
                    <p class="mt-3 text-gray-600">Type "morning motivation" or "Friday product update". Google Gemini drafts a social-ready post; you keep it or regenerate.</p>
                </div>

                <div>
                    <div class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Fan out</div>
                    <h2 class="mt-2 text-xl font-semibold text-gray-900">Posts go everywhere</h2>
                    <p class="mt-3 text-gray-600">Connect Facebook, Instagram, or LinkedIn once. Every generated prompt is dispatched as a queued job per connected account; failures land in the post log.</p>
                </div>

                <div>
                    <div class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Schedule</div>
                    <h2 class="mt-2 text-xl font-semibold text-gray-900">Set it and step away</h2>
                    <p class="mt-3 text-gray-600">Pick a prompt and a time of day. The cron worker checks every minute and re-runs the post for you. Pause any schedule with one click.</p>
                </div>

            </div>
        </section>

        {{-- Footer --}}
        <footer class="border-t border-gray-100">
            <div class="max-w-6xl mx-auto px-6 py-6 text-xs text-gray-400 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <span>&copy; {{ date('Y') }} {{ config('app.name') }}.</span>
                <span>Laravel {{ Illuminate\Foundation\Application::VERSION }} &middot; PHP {{ PHP_VERSION }}</span>
            </div>
        </footer>

    </body>
</html>
