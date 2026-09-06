<?php

namespace App\Http\Resources;

use App\Enums\QuestionsDifficulty;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row in a contest's problem list. Only served once the viewer may access the
 * contest's problems (see ContestService::canAccessProblems).
 */
class ContestProblemSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'alias' => (string) $this->alias,
            'position' => (int) $this->position,
            'points' => (int) $this->points,
            'question' => [
                'id' => (int) $this->question?->id,
                'title' => (string) $this->question?->title,
                'difficulty' => $this->question?->difficulty instanceof QuestionsDifficulty
                    ? $this->question->difficulty->value
                    : (string) $this->question?->difficulty,
            ],
            'is_solved' => (bool) ($this->question?->is_solved ?? false),
        ];
    }
}
