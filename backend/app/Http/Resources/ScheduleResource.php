<?php

namespace App\Http\Resources;

use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Schedule
 */
class ScheduleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'prompt_id' => $this->prompt_id,
            // Eager-loaded as prompt:id,title in the controller. Kept minimal.
            'prompt' => $this->whenLoaded('prompt', fn () => [
                'id' => $this->prompt->id,
                'title' => $this->prompt->title,
            ]),
            // Stored as a TIME column ("09:30:00"); the UI uses HH:MM.
            'post_time' => substr((string) $this->post_time, 0, 5),
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
