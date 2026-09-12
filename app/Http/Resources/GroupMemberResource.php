<?php

namespace App\Http\Resources;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupMemberType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupMemberResource extends JsonResource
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
            'type' => $this->type instanceof GroupMemberType
                ? $this->type->value
                : (string) $this->type,
            'user' => [
                'id' => $this->user_id === null ? null : (int) $this->user_id,
                'name' => $this->whenLoaded('user', fn () => $this->user?->name),
            ],
            'rejection_note' => $this->rejection_note,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
