<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContestSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
            'state' => $this->derivedState(),
            'starts_at' => $this->starts_at?->toISOString(),
            'ends_at' => $this->ends_at?->toISOString(),
            'is_team_based' => (bool) $this->is_team_based,
            'allow_virtual' => (bool) $this->allow_virtual,
            'group_id' => $this->group_id === null ? null : (int) $this->group_id,
            'participants_count' => (int) ($this->participants_count ?? 0),
            'creator' => [
                'id' => $this->created_by === null ? null : (int) $this->created_by,
                'name' => $this->creator?->name,
            ],
        ];
    }
}
