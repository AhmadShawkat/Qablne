<?php

namespace App\Http\Resources;

use App\Enums\QuestionVisibility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SheetSummaryResource extends JsonResource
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
            'visibility' => $this->visibility instanceof QuestionVisibility
                ? $this->visibility->value
                : (string) $this->visibility,
            'group_id' => $this->group_id === null ? null : (int) $this->group_id,
            'questions_count' => (int) ($this->questions_count ?? 0),
            'creator' => [
                'id' => $this->created_by === null ? null : (int) $this->created_by,
                'name' => $this->creator?->name,
            ],
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
