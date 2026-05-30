{{--
    Renders toast-style flash messages for session('status') (success)
    and session('error') (failure). Auto-dismiss after 5s. Click X to
    close immediately. Lives in the app layout once -- every controller
    `with('status', ...)` / `with('error', ...)` shows up here.

    Implementation note: a fixed-position container holds Alpine roots,
    one per message. We avoid using `x-transition` to keep this tiny.
--}}

@if (session('status') || session('error'))
    <div class="fixed top-4 right-4 z-50 space-y-2 max-w-sm w-full pointer-events-none">

        @if (session('status'))
            <div
                x-data="{ show: true, timeout: null }"
                x-init="timeout = setTimeout(() => show = false, 5000)"
                x-show="show"
                @click.outside.window="clearTimeout(timeout)"
                class="pointer-events-auto bg-white border border-emerald-200 rounded-lg shadow-soft-lg overflow-hidden">
                <div class="flex items-start gap-3 px-4 py-3">
                    <span class="shrink-0 mt-0.5 text-emerald-500">
                        <x-icon name="check-circle" class="w-5 h-5" />
                    </span>
                    <p class="text-sm text-slate-800 flex-1">{{ session('status') }}</p>
                    <button type="button" @click="show = false; clearTimeout(timeout)" class="shrink-0 text-slate-400 hover:text-slate-600">
                        <x-icon name="x-mark" class="w-4 h-4" />
                    </button>
                </div>
                <div class="h-0.5 bg-emerald-500 origin-left"
                     x-init="$el.style.animation = 'flash-shrink 5s linear forwards'"></div>
            </div>
        @endif

        @if (session('error'))
            <div
                x-data="{ show: true, timeout: null }"
                x-init="timeout = setTimeout(() => show = false, 7000)"
                x-show="show"
                class="pointer-events-auto bg-white border border-rose-200 rounded-lg shadow-soft-lg overflow-hidden">
                <div class="flex items-start gap-3 px-4 py-3">
                    <span class="shrink-0 mt-0.5 text-rose-500">
                        <x-icon name="exclamation-triangle" class="w-5 h-5" />
                    </span>
                    <p class="text-sm text-slate-800 flex-1">{{ session('error') }}</p>
                    <button type="button" @click="show = false; clearTimeout(timeout)" class="shrink-0 text-slate-400 hover:text-slate-600">
                        <x-icon name="x-mark" class="w-4 h-4" />
                    </button>
                </div>
                <div class="h-0.5 bg-rose-500 origin-left"
                     x-init="$el.style.animation = 'flash-shrink 7s linear forwards'"></div>
            </div>
        @endif

    </div>

    <style>
        @keyframes flash-shrink {
            from { transform: scaleX(1); }
            to   { transform: scaleX(0); }
        }
    </style>
@endif
