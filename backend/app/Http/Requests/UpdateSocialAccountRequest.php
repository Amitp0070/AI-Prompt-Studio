<?php

namespace App\Http\Requests;

use App\Models\SocialAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSocialAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var SocialAccount|null $account */
        $account = $this->route('social_account');

        return $account !== null
            && $this->user() !== null
            && $account->user_id === $this->user()->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // platform is immutable once set; an account with one platform
            // can't be reassigned to another. UI should disable the field.
            'platform' => ['sometimes', Rule::in(['facebook', 'instagram', 'linkedin'])],
            'access_token' => ['sometimes', 'string', 'min:10', 'max:2048'],
            'page_id' => ['nullable', 'string', 'max:255'],
            'author_urn' => ['required_if:platform,linkedin', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'author_urn.required_if' => 'LinkedIn accounts require an author URN (e.g. urn:li:person:abc123).',
        ];
    }
}
