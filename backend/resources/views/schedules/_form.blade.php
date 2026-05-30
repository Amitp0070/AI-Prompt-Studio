{{-- Shared fields for schedule create + edit. --}}

<div>
    <x-input-label for="prompt_id" :value="__('Prompt')" />
    <select id="prompt_id" name="prompt_id" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
        <option value="">— pick a prompt —</option>
        @foreach ($prompts as $p)
            <option value="{{ $p->id }}" @selected(old('prompt_id', $schedule->prompt_id ?? null) == $p->id)>{{ $p->title ?: '(no title)' }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('prompt_id')" class="mt-2" />
    @if ($prompts->isEmpty())
        <p class="mt-1 text-xs text-red-600">You have no prompts yet. <a href="{{ route('prompts.create') }}" class="underline">Generate one first</a>.</p>
    @endif
</div>

<div class="mt-4">
    <x-input-label for="post_time" :value="__('Time of day')" />
    <x-text-input
        id="post_time" name="post_time" type="time" class="mt-1 block w-full"
        :value="old('post_time', isset($schedule) ? \Illuminate\Support\Str::limit($schedule->post_time, 5, '') : '09:00')" required />
    <x-input-error :messages="$errors->get('post_time')" class="mt-2" />
    <p class="mt-1 text-xs text-gray-400">HH:MM in the server's timezone. The scheduler ticks every minute.</p>
</div>

<div class="mt-4">
    <label class="inline-flex items-center">
        <input type="hidden" name="is_active" value="0" />
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $schedule->is_active ?? true))
            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
        <span class="ml-2 text-sm text-gray-700">Active</span>
    </label>
    <p class="mt-1 text-xs text-gray-400">Uncheck to pause this schedule without deleting it.</p>
</div>
