<?php

namespace App\Http\Resources;

use App\Enums\ContestStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContestDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
            'description' => $this->description,
            'status' => $this->status instanceof ContestStatus
                ? $this->status->value
                : (string) $this->status,
            'state' => $this->derivedState(),
            'starts_at' => $this->starts_at?->toISOString(),
            'ends_at' => $this->ends_at?->toISOString(),
            'freeze_minutes' => (int) $this->freeze_minutes,
            'penalty_per_wrong' => (int) $this->penalty_per_wrong,
            'is_team_based' => (bool) $this->is_team_based,
            'allow_virtual' => (bool) $this->allow_virtual,
            'group_id' => $this->group_id === null ? null : (int) $this->group_id,
            'participants_count' => (int) ($this->participants_count ?? 0),
            'is_registered' => (bool) $this->is_registered,
            'can_access_problems' => (bool) $this->can_access_problems,
            'creator' => [
                'id' => $this->created_by === null ? null : (int) $this->created_by,
                'name' => $this->creator?->name,
            ],
        ];
    }
}
