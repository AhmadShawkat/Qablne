<?php

namespace App\Http\Resources;

use App\Enums\CoachApplicationStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CoachApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'status' => $this->status instanceof CoachApplicationStatus
                ? $this->status->value
                : (string) $this->status,
            'motivation' => $this->motivation,
            'bio' => $this->bio,
            'codeforces_url' => $this->when(filled($this->codeforces_url), $this->codeforces_url),
            'leetcode_url' => $this->when(filled($this->leetcode_url), $this->leetcode_url),
            'github_url' => $this->when(filled($this->github_url), $this->github_url),
            'category_ids' => array_map('intval', $this->category_ids ?? []),
            'rejection_note' => $this->rejection_note,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
