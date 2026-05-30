<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans">

        {{-- Outer Alpine scope so the topbar hamburger can toggle the
             mobile drawer. The whole admin shell sits inside this root. --}}
        <div x-data="{ navOpen: false }" class="min-h-full">

            {{-- Mobile drawer (< md) --}}
            <div x-cloak x-show="navOpen" class="md:hidden">

                {{-- Backdrop --}}
                <div
                    x-show="navOpen"
                    x-transition:enter="transition-opacity ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition-opacity ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="navOpen = false"
                    class="fixed inset-0 bg-slate-900/60 z-30"
                    aria-hidden="true"></div>

                {{-- Drawer panel --}}
                <aside
                    x-show="navOpen"
                    x-transition:enter="transition transform ease-out duration-200"
                    x-transition:enter-start="-translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition transform ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="-translate-x-full"
                    class="fixed inset-y-0 left-0 w-72 max-w-[85%] bg-slate-900 z-40 shadow-xl">

                    <button
                        type="button"
                        @click="navOpen = false"
                        class="absolute top-4 right-4 text-slate-400 hover:text-white p-1 rounded">
                        <x-icon name="x-mark" class="w-5 h-5" />
                        <span class="sr-only">Close navigation</span>
                    </button>

                    @include('layouts.partials.sidebar')
                </aside>
            </div>

            {{-- Desktop sidebar (md+, fixed) --}}
            <aside class="hidden md:flex md:flex-col md:fixed md:inset-y-0 md:w-64 bg-slate-900 z-30">
                @include('layouts.partials.sidebar')
            </aside>

            {{-- Main column --}}
            <div class="md:pl-64 flex flex-col min-h-screen">

                {{-- Sticky topbar --}}
                <header class="sticky top-0 z-20 bg-white/85 backdrop-blur border-b border-slate-200">
                    <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center gap-4">
                        <button
                            type="button"
                            @click="navOpen = true"
                            class="md:hidden -ml-1 p-2 text-slate-700 hover:bg-slate-100 rounded-md transition">
                            <x-icon name="bars-3" class="w-6 h-6" />
                            <span class="sr-only">Open navigation</span>
                        </button>

                        @isset($header)
                            <div class="flex-1 min-w-0">{{ $header }}</div>
                        @else
                            <div class="flex-1"></div>
                        @endisset
                    </div>
                </header>

                {{-- Page content --}}
                <main class="flex-1">
                    {{ $slot }}
                </main>
            </div>
        </div>

        {{-- Toast-style flash messages. Reads session('status'/'error'). --}}
        <x-flash />

        {{-- `x-cloak` hides Alpine-bound elements until Alpine boots, so
             the drawer doesn't flash open on mobile during page load. --}}
        <style>[x-cloak] { display: none !important; }</style>
    </body>
</html>
