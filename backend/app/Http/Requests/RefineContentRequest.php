<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates an AI "refine"/edit request. The instruction is a free-form
 * directive ("make it shorter", "more professional", a custom note, …);
 * frontend presets map onto this same field, so the backend stays generic.
 */
class RefineContentRequest extends FormRequest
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
            'instruction' => ['required', 'string', 'min:3', 'max:500'],
            // Optional: refine the client's current editor text (incl. unsaved
            // edits). When omitted, the stored prompt content is used.
            'content' => ['sometimes', 'string', 'min:1', 'max:10000'],
            // Optional preset key for AI-usage analytics (Phase 4). Free-form
            // "custom" edits default here.
            'action' => [
                'sometimes',
                'string',
                'in:rewrite,professional,casual,shorter,longer,improve,grammar,custom',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'instruction.required' => 'An editing instruction is required.',
            'instruction.min' => 'The instruction must be at least :min characters.',
            'instruction.max' => 'The instruction must not exceed :max characters.',
        ];
    }
}
