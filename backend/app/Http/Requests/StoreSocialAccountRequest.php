<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSocialAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is enforced at the route level via the auth
        // middleware; once authenticated, any user may create a social
        // account on their own account.
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'platform' => ['required', Rule::in(['facebook', 'instagram', 'linkedin'])],
            'access_token' => ['required', 'string', 'min:10', 'max:2048'],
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
