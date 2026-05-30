{{--
    Sidebar inner content. Rendered twice on a page: once inside the
    fixed desktop aside (md+), once inside the mobile drawer (< md).
    Keeps brand + nav + user card consistent across both.
--}}

<div class="flex flex-col h-full">

    {{-- Brand --}}
    <div class="h-16 px-5 flex items-center gap-2.5 border-b border-slate-800 shrink-0">
        <span class="inline-flex w-7 h-7 items-center justify-center rounded-md bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/30">
            <x-icon name="sparkles" class="w-4 h-4" />
        </span>
        <span class="text-white font-semibold tracking-tight">{{ config('app.name') }}</span>
    </div>

    {{-- Primary nav --}}
    <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto">
        <p class="px-3 mb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Workspace</p>

        <x-sidebar-link
            :href="route('dashboard')"
            icon="home"
            :active="request()->routeIs('dashboard')">Dashboard</x-sidebar-link>

        <x-sidebar-link
            :href="route('prompts.index')"
            icon="sparkles"
            :active="request()->routeIs('prompts.*')">Prompts</x-sidebar-link>

        <x-sidebar-link
            :href="route('social-accounts.index')"
            icon="link"
            :active="request()->routeIs('social-accounts.*')">Accounts</x-sidebar-link>

        <x-sidebar-link
            :href="route('publish.index')"
            icon="paper-airplane"
            :active="request()->routeIs('publish.*')">Publish Center</x-sidebar-link>

        <x-sidebar-link
            :href="route('schedules.index')"
            icon="calendar"
            :active="request()->routeIs('schedules.*')">Schedules</x-sidebar-link>

        <x-sidebar-link
            :href="route('post-logs.index')"
            icon="queue-list"
            :active="request()->routeIs('post-logs.*')">Post logs</x-sidebar-link>
    </nav>

    {{-- User card + account actions --}}
    @auth
        <div class="border-t border-slate-800 px-3 py-4 shrink-0">
            <div class="flex items-center gap-3 px-2 py-1.5">
                <span class="inline-flex w-9 h-9 items-center justify-center rounded-full bg-slate-700 text-slate-100 text-sm font-medium ring-1 ring-slate-600">
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm text-white font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ auth()->user()->email }}</p>
                </div>
            </div>

            <div class="mt-2 space-y-0.5">
                <x-sidebar-link
                    :href="route('profile.edit')"
                    icon="user-circle"
                    :active="request()->routeIs('profile.*')">Profile</x-sidebar-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="group w-full flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium text-slate-300 hover:bg-slate-800/60 hover:text-white transition">
                        <x-icon name="arrow-right" class="w-5 h-5 text-slate-400 group-hover:text-white" />
                        <span>Log out</span>
                    </button>
                </form>
            </div>
        </div>
    @endauth
</div>
