{{-- Shared fields for social-accounts create + edit.
     The container element must own the x-data state. --}}

<div>
    <x-input-label for="platform" :value="__('Platform')" />
    <select
        id="platform"
        name="platform"
        x-model="platform"
        @if ($mode === 'edit') disabled @endif
        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
        <option value="facebook">Facebook</option>
        <option value="instagram">Instagram</option>
        <option value="linkedin">LinkedIn</option>
    </select>
    <x-input-error :messages="$errors->get('platform')" class="mt-2" />
    @if ($mode === 'edit')
        {{-- Re-include the disabled select's value so the form submission carries the platform. --}}
        <input type="hidden" name="platform" :value="platform" />
        <p class="mt-1 text-xs text-gray-400">Platform is locked after creation.</p>
    @endif
</div>

<div class="mt-4">
    <x-input-label for="access_token" :value="__('Access token')" />
    <x-text-input id="access_token" name="access_token" type="password" autocomplete="off" class="mt-1 block w-full"
        :value="old('access_token', $account->access_token ?? '')" required minlength="10" />
    <x-input-error :messages="$errors->get('access_token')" class="mt-2" />
    <p class="mt-1 text-xs text-gray-400">Stored encrypted at rest. Min 10 chars.</p>
</div>

<div class="mt-4" x-show="platform !== 'linkedin'">
    <x-input-label for="page_id" :value="__('Page ID')" />
    <x-text-input id="page_id" name="page_id" type="text" class="mt-1 block w-full"
        :value="old('page_id', $account->page_id ?? '')" />
    <x-input-error :messages="$errors->get('page_id')" class="mt-2" />
    <p class="mt-1 text-xs text-gray-400">Facebook page id or Instagram business account id.</p>
</div>

<div class="mt-4" x-show="platform === 'linkedin'">
    <x-input-label for="author_urn" :value="__('Author URN')" />
    <x-text-input id="author_urn" name="author_urn" type="text" class="mt-1 block w-full"
        :value="old('author_urn', $account->author_urn ?? '')" placeholder="urn:li:person:abc-123" />
    <x-input-error :messages="$errors->get('author_urn')" class="mt-2" />
    <p class="mt-1 text-xs text-gray-400">Required for LinkedIn. Find yours via the LinkedIn API.</p>
</div>
