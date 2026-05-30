<?php

namespace App\Http\Resources;

use App\Models\Prompt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Prompt
 */
class PromptResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'image_url' => $this->image_url,
            'status' => $this->status,
            // Phase 3: derived workspace status (additive; raw `status` kept).
            'content_status' => $this->deriveContentStatus(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Derive draft/scheduled/published (priority: scheduled > published >
     * draft). Uses the withCount aliases when present (Library index);
     * falls back to the raw status when counts aren't eager-loaded.
     */
    private function deriveContentStatus(): string
    {
        $activeSchedules = $this->active_schedules_count;
        $successLogs = $this->success_logs_count;

        if ($activeSchedules === null || $successLogs === null) {
            return $this->status === 'posted' ? 'published' : 'draft';
        }

        return $activeSchedules > 0
            ? 'scheduled'
            : ($successLogs > 0 ? 'published' : 'draft');
    }
}
