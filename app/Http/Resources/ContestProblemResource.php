<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A single contest problem's full payload. Access is already authorized by
 * contest membership + window (ContestService::canAccessProblems), so this
 * intentionally reveals the question statement/samples even when the underlying
 * question is private/unpublished. It never exposes hidden test cases.
 */
class ContestProblemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'alias' => (string) $this->alias,
            'points' => (int) $this->points,
            'position' => (int) $this->position,
            'question' => QuestionDetailResource::make($this->question)->resolve($request),
        ];
    }
}
