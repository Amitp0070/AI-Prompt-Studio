<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a Publish Center submission.
 *
 *   prompt_id        the prompt to publish (must belong to caller)
 *   account_ids[]    selected social accounts (must belong to caller)
 *   schedule_mode    "now" or "later"
 *   publish_at       required only when schedule_mode = later;
 *                    must be a date in the future
 */
class PublishPromptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            // exists-by-owner closes the cross-user hole at the request
            // layer; SocialPostService::postToAccounts is also user-scoped
            // as defence-in-depth.
            'prompt_id'     => ['required', 'integer', "exists:prompts,id,user_id,{$userId}"],
            'account_ids'   => ['required', 'array', 'min:1', 'max:20'],
            'account_ids.*' => ['integer', "exists:social_accounts,id,user_id,{$userId}"],
            'schedule_mode' => ['required', 'in:now,later'],
            'publish_at'    => ['required_if:schedule_mode,later', 'nullable', 'date', 'after_or_equal:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'account_ids.required' => 'Pick at least one connected account.',
            'account_ids.*.exists' => 'One of the selected accounts is not yours.',
            'prompt_id.exists'     => 'Selected prompt is not yours.',
            'publish_at.required_if' => 'A future date/time is required when scheduling.',
            'publish_at.after_or_equal' => 'The scheduled time must be now or later.',
        ];
    }
}
