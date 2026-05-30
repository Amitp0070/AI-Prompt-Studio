<x-app-layout>
    <x-slot name="header">
        <x-page-header
            title="Publish Center"
            description="Send a generated prompt to selected social accounts. Publish now or schedule for later." />
    </x-slot>

    <div class="py-8 px-4 sm:px-6 lg:px-8">
        <div class="max-w-5xl mx-auto">

            {{-- Empty-state gates: if the user has no prompts OR no accounts,
                 the form can't do anything useful, so we short-circuit with
                 a friendly CTA. --}}
            @if ($prompts->isEmpty())
                <x-card>
                    <x-empty-state
                        icon="sparkles"
                        title="Generate your first prompt"
                        description="The Publish Center sends previously-generated prompts to your connected social accounts. You'll need at least one prompt first.">
                        <x-button :href="route('prompts.create')" icon="plus">Generate prompt</x-button>
                    </x-empty-state>
                </x-card>

            @elseif ($accounts->isEmpty())
                <x-card>
                    <x-empty-state
                        icon="link"
                        title="Connect a social account"
                        description="The Publish Center sends to your connected social accounts. You'll need at least one connected.">
                        <x-button :href="route('social-accounts.create')" icon="plus">Connect account</x-button>
                    </x-empty-state>
                </x-card>

            @else
                <form
                    method="POST"
                    action="{{ route('publish.store') }}"
                    x-data="{
                        promptId: {{ old('prompt_id') ? (int) old('prompt_id') : 'null' }},
                        selectedAccounts: {{ collect((array) old('account_ids', []))->map(fn ($id) => (int) $id)->toJson() }},
                        scheduleMode: '{{ old('schedule_mode', 'now') }}',
                        submitting: false,
                        toggleAccount(id) {
                            const i = this.selectedAccounts.indexOf(id);
                            if (i === -1) this.selectedAccounts.push(id);
                            else this.selectedAccounts.splice(i, 1);
                        },
                        canSubmit() {
                            if (this.submitting) return false;
                            if (!this.promptId) return false;
                            if (this.selectedAccounts.length === 0) return false;
                            return true;
                        }
                    }"
                    @submit="submitting = true"
                    class="space-y-6">
                    @csrf

                    {{-- 1. Choose a prompt --}}
                    <x-card
                        title="1. Choose a prompt"
                        description="Latest 50 prompts you've generated.">

                        <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                            @foreach ($prompts as $p)
                                <label
                                    :class="promptId === {{ $p->id }}
                                        ? 'border-brand-500 ring-2 ring-brand-500/30 bg-brand-50/40'
                                        : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50'"
                                    class="flex items-start gap-3 p-3 border rounded-lg cursor-pointer transition">
                                    <input
                                        type="radio"
                                        name="prompt_id"
                                        value="{{ $p->id }}"
                                        x-model.number="promptId"
                                        class="mt-1 h-4 w-4 text-brand-600 border-slate-300 focus:ring-brand-500" />
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium text-slate-900 truncate">{{ $p->title ?: '(no title)' }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500 line-clamp-2">{{ \Illuminate\Support\Str::limit($p->content, 160) }}</p>
                                        <p class="mt-1 text-[11px] text-slate-400">{{ $p->created_at?->diffForHumans() }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <x-input-error :messages="$errors->get('prompt_id')" class="mt-3" />
                    </x-card>

                    {{-- 2. Choose accounts --}}
                    <x-card
                        title="2. Choose accounts"
                        description="Tap each platform to include it. Nothing is selected by default.">

                        <x-slot name="actions">
                            <span class="text-xs text-slate-500">
                                <span x-text="selectedAccounts.length"></span> selected
                            </span>
                        </x-slot>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($accounts as $a)
                                @php
                                    $platformIcon = match ($a->platform) {
                                        'facebook'  => 'logo-facebook',
                                        'instagram' => 'logo-instagram',
                                        'linkedin'  => 'logo-linkedin',
                                        default     => 'link',
                                    };
                                    $platformColor = match ($a->platform) {
                                        'facebook'  => 'text-blue-600',
                                        'instagram' => 'text-pink-600',
                                        'linkedin'  => 'text-sky-700',
                                        default     => 'text-slate-500',
                                    };
                                    $identifier = $a->platform === 'linkedin' ? ($a->author_urn ?: '— missing —') : ($a->page_id ?: '—');
                                @endphp

                                <label
                                    :class="selectedAccounts.includes({{ $a->id }})
                                        ? 'border-brand-500 ring-2 ring-brand-500/30 bg-brand-50/40'
                                        : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50'"
                                    class="flex items-start gap-3 p-4 border rounded-lg cursor-pointer transition">
                                    <input
                                        type="checkbox"
                                        name="account_ids[]"
                                        value="{{ $a->id }}"
                                        x-bind:checked="selectedAccounts.includes({{ $a->id }})"
                                        @change="toggleAccount({{ $a->id }})"
                                        class="mt-0.5 h-4 w-4 rounded text-brand-600 border-slate-300 focus:ring-brand-500" />
                                    <span class="inline-flex w-8 h-8 items-center justify-center rounded-md bg-slate-50 {{ $platformColor }}">
                                        <x-icon :name="$platformIcon" class="w-5 h-5" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium text-slate-900 capitalize">{{ $a->platform }}</p>
                                        <p class="text-xs text-slate-500 truncate font-mono">{{ $identifier }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <x-input-error :messages="$errors->get('account_ids')" class="mt-3" />
                        <x-input-error :messages="$errors->get('account_ids.0')" class="mt-1" />
                    </x-card>

                    {{-- 3. When --}}
                    <x-card title="3. When">
                        <div class="space-y-3">
                            <label class="flex items-center gap-3 p-3 border rounded-lg cursor-pointer"
                                :class="scheduleMode === 'now' ? 'border-brand-500 bg-brand-50/40' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="schedule_mode" value="now"
                                    x-model="scheduleMode"
                                    class="h-4 w-4 text-brand-600 border-slate-300 focus:ring-brand-500" />
                                <div>
                                    <p class="text-sm font-medium text-slate-900">Publish now</p>
                                    <p class="text-xs text-slate-500">Jobs queue immediately; the worker posts within seconds.</p>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3 border rounded-lg cursor-pointer"
                                :class="scheduleMode === 'later' ? 'border-brand-500 bg-brand-50/40' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="schedule_mode" value="later"
                                    x-model="scheduleMode"
                                    class="mt-1 h-4 w-4 text-brand-600 border-slate-300 focus:ring-brand-500" />
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-slate-900">Schedule for later</p>
                                    <p class="text-xs text-slate-500">Job sits in the queue with a delay; worker picks it up at the chosen time.</p>

                                    <div class="mt-2" x-show="scheduleMode === 'later'" x-cloak>
                                        <input
                                            type="datetime-local"
                                            name="publish_at"
                                            value="{{ old('publish_at') }}"
                                            class="mt-1 block w-full sm:w-auto border-slate-300 focus:border-brand-500 focus:ring-brand-500 rounded-md shadow-sm text-sm" />
                                        <x-input-error :messages="$errors->get('publish_at')" class="mt-1" />
                                    </div>
                                </div>
                            </label>
                        </div>
                    </x-card>

                    {{-- Submit --}}
                    <div class="flex items-center justify-end gap-3">
                        <x-button
                            :href="route('prompts.index')"
                            variant="ghost"
                            type="button">Cancel</x-button>

                        <x-button
                            type="submit"
                            icon="paper-airplane"
                            x-bind:disabled="!canSubmit()"
                            x-bind:class="!canSubmit() ? 'opacity-50 cursor-not-allowed' : ''">
                            <span x-show="!submitting">Publish</span>
                            <span x-show="submitting" x-cloak>Publishing…</span>
                        </x-button>
                    </div>
                </form>
            @endif

        </div>
    </div>
</x-app-layout>
