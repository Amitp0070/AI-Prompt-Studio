<?php

namespace App\Http\Resources;

use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SocialAccount
 */
class SocialAccountResource extends JsonResource
{
    /**
     * The access_token is encrypted at rest and is a secret -- it is
     * never serialised back to the client. We expose only `has_token`
     * so the UI can show a "connected" state without leaking the value.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'platform' => $this->platform,
            'page_id' => $this->page_id,
            'author_urn' => $this->author_urn,
            'has_token' => filled($this->access_token),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
