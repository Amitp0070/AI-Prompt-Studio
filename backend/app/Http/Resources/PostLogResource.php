<?php

namespace App\Http\Resources;

use App\Models\PostLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PostLog
 */
class PostLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'prompt_id' => $this->prompt_id,
            'platform' => $this->platform,
            'status' => $this->status,
            'response' => $this->response,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
