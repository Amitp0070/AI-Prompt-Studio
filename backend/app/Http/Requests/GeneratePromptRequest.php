<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GeneratePromptRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Returns true for now -- authentication enforcement is added
     * to the route in Phase 2 (step 2.8). Once Phase 2 lands this
     * may switch to `(bool) $this->user()` if we want finer-grained
     * per-user authorisation here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'topic' => ['required', 'string', 'min:3', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'topic.required' => 'A topic is required.',
            'topic.min' => 'The topic must be at least :min characters.',
            'topic.max' => 'The topic must not exceed :max characters.',
        ];
    }
}
