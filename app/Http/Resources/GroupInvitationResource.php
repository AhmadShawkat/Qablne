<?php

namespace App\Http\Resources;

use App\Enums\GroupMemberStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupInvitationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'status' => $this->status instanceof GroupMemberStatus
                ? $this->status->value
                : (string) $this->status,
            'group' => [
                'id' => (int) $this->group_id,
                'name' => $this->whenLoaded('group', fn () => $this->group?->name),
                'visibility' => $this->whenLoaded(
                    'group',
                    fn () => $this->group?->visibility?->value
                ),
            ],
            'invited_by' => [
                'id' => $this->invited_by === null ? null : (int) $this->invited_by,
                'name' => $this->whenLoaded('inviter', fn () => $this->inviter?->name),
            ],
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
