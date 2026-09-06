<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CoachProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'user' => [
                'id' => (int) $this->user?->id,
                'name' => $this->user?->name,
            ],
            'bio' => $this->bio,
            'codeforces_url' => $this->when(filled($this->codeforces_url), $this->codeforces_url),
            'leetcode_url' => $this->when(filled($this->leetcode_url), $this->leetcode_url),
            'github_url' => $this->when(filled($this->github_url), $this->github_url),
            'is_active' => (bool) $this->is_active,
            'categories' => $this->whenLoaded('categories', fn () => $this->categories
                ->map(fn ($category) => [
                    'id' => (int) $category->id,
                    'name' => $category->name,
                ])->all()),
        ];
    }
}
