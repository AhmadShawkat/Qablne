<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TutorialResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'question_id' => (int) $this->question_id,
            'body' => (string) $this->body,
            'video_urls' => $this->video_urls ?? [],
            'author' => [
                'id' => $this->created_by === null ? null : (int) $this->created_by,
                'name' => $this->creator?->name,
            ],
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
