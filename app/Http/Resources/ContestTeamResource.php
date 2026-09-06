<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContestTeamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'contest_id' => (int) $this->contest_id,
            'name' => (string) $this->name,
            'members' => $this->whenLoaded('members', fn () => $this->members
                ->map(fn ($member) => [
                    'id' => (int) $member->id,
                    'name' => $member->name,
                    'is_captain' => (bool) $member->pivot->is_captain,
                ])
                ->values()
                ->all(), []),
        ];
    }
}
