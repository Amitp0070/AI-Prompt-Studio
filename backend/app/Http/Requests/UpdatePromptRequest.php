<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates an edit to an existing prompt's editable fields. Ownership is
 * enforced in the controller (authorizeOwnership), mirroring the rest of
 * the Api\PromptController. `status` is intentionally NOT editable here —
 * it is managed by the publish/schedule flows.
 */
class UpdatePromptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'content' => ['sometimes', 'string', 'min:1'],
            'image_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ];
    }
}
