<?php

namespace App\Http\Resources;

use App\Enums\GroupJoinPolicy;
use App\Enums\GroupMemberStatus;
use App\Enums\QuestionVisibility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $membership = $this->relationLoaded('members') ? $this->members->first() : null;

        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'description' => $this->description,
            'visibility' => $this->visibility instanceof QuestionVisibility
                ? $this->visibility->value
                : (string) $this->visibility,
            'join_policy' => $this->join_policy instanceof GroupJoinPolicy
                ? $this->join_policy->value
                : (string) $this->join_policy,
            'registration_opens_at' => $this->registration_opens_at?->toISOString(),
            'registration_closes_at' => $this->registration_closes_at?->toISOString(),
            'members_count' => (int) ($this->members_count ?? 0),
            'membership_status' => $membership?->status?->value,
            'is_member' => $membership !== null && $membership->status === GroupMemberStatus::Accepted,
            'is_owner' => $user !== null && $this->created_by === $user->id,
            'can_manage' => $user !== null && ($user->isAdmin() || $this->created_by === $user->id),
            'creator' => [
                'id' => $this->created_by === null ? null : (int) $this->created_by,
                'name' => $this->creator?->name,
            ],
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
